<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Course;
use App\Models\CourseSchedule;
use App\Models\SessionReport;
use App\Models\Student;
use App\Models\WeeklyMaterial;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReportController extends Controller
{
    // 1. Halaman Riwayat & Rekap Asisten Praktikum
    public function asprakIndex(Request $request)
    {
        $user = Auth::user();

        // Gabungkan mata kuliah dari jadwal mengajar reguler & jadwal pengawas UTP/UAP
        $regularCourses = $user->schedulesAsAsprak()->with('course')->get()->pluck('course');
        $proctorCourses = $user->proctoredReports()->with('schedule.course')->get()->pluck('schedule.course');
        $courses = $regularCourses->merge($proctorCourses)->filter()->unique('id')->values();

        $selectedCourseId = $request->query('course_id');
        $selectedCourse = null;
        $reports = collect();
        $now = Carbon::now('Asia/Jakarta');
        $currentTime = $now->format('H:i:s');

        if ($selectedCourseId) {
            $selectedCourse = Course::find($selectedCourseId);

            // Sinkronisasi seluruh jadwal mata kuliah tersebut dengan materi pekanan
            $allCourseSchedules = CourseSchedule::where('course_id', $selectedCourseId)->get();
            $materials = WeeklyMaterial::where('course_id', $selectedCourseId)
                ->orderBy('week_number')
                ->get();

            foreach ($allCourseSchedules as $sch) {
                foreach ($materials as $mat) {
                    SessionReport::firstOrCreate(
                        [
                            'schedule_id' => $sch->id,
                            'material_id' => $mat->id,
                        ],
                        [
                            'session_date' => $now->toDateString(),
                            'status'       => 'pending',
                        ]
                    );
                }
            }

            // Jadwal reguler milik asprak ini
            $myRegularScheduleIds = $user->schedulesAsAsprak()
                ->where('course_id', $selectedCourseId)
                ->pluck('course_schedules.id');

            // Laporan sesi UTP/UAP di mana asprak ini ditunjuk sebagai pengawas acak
            $myProctoredReportIds = $user->proctoredReports()
                ->whereHas('schedule', fn($q) => $q->where('course_id', $selectedCourseId))
                ->pluck('session_reports.id');

            $reports = SessionReport::with(['schedule.course', 'material', 'proctors'])
                ->where(function ($query) use ($myRegularScheduleIds, $myProctoredReportIds) {
                    // Tampilkan jadwal reguler (kecuali jika sesi itu sudah dialihkan ke pengawas UTP/UAP lain)
                    $query->where(function ($q) use ($myRegularScheduleIds) {
                        $q->whereIn('schedule_id', $myRegularScheduleIds)
                          ->where('is_exam_session', false);
                    })
                    // Atau tampilkan sesi UTP/UAP yang ditugaskan kepada asprak ini
                    ->orWhereIn('id', $myProctoredReportIds);
                })
                ->get()
                ->sortBy([
                    fn($a, $b) => $a->material->week_number <=> $b->material->week_number,
                    fn($a, $b) => $a->schedule->class_name <=> $b->schedule->class_name,
                ]);
        }

        return view('asprak.riwayat', compact(
            'courses',
            'selectedCourseId',
            'selectedCourse',
            'reports',
            'now',
            'currentTime'
        ));
    }

    // 2. Halaman Formulir Berita Acara & Absensi
    public function edit(SessionReport $report)
    {
        $report->load(['schedule.course', 'schedule.aspraks', 'proctors', 'material', 'attendances.student']);

        // Kunci akses UTP/UAP jika jadwal ujian belum dimulai
        if ($report->is_exam_session) {
            $now = Carbon::now('Asia/Jakarta');
            $startTime = $report->exam_start_time ?? $report->schedule->start_time;
            $examStart = Carbon::parse($report->session_date . ' ' . $startTime, 'Asia/Jakarta');

            if ($now->lt($examStart)) {
                return redirect()->route('asprak.riwayat', ['course_id' => $report->schedule->course_id])
                    ->with('error', 'Sesi pengawasan UTP/UAP baru dapat dibuka mulai ' . $examStart->locale('id')->translatedFormat('l, d F Y H:i') . ' WIB.');
            }
        }

        $students = Student::where('class_name', $report->schedule->class_name)
            ->orderBy('nim')
            ->get();

        foreach ($students as $student) {
            Attendance::firstOrCreate(
                [
                    'report_id'  => $report->id,
                    'student_id' => $student->id,
                ],
                [
                    'status' => 'H',
                ]
            );
        }

        $report->load(['attendances.student']);

        $savedReportIds = SessionReport::where('schedule_id', $report->schedule_id)
            ->where('status', 'saved')
            ->pluck('id');

        $totalSavedSessions = $savedReportIds->count();
        $percentages = [];

        foreach ($report->attendances as $att) {
            if ($totalSavedSessions === 0) {
                $percentages[$att->student_id] = 100;
            } else {
                $hadirCount = Attendance::whereIn('report_id', $savedReportIds)
                    ->where('student_id', $att->student_id)
                    ->where('status', 'H')
                    ->count();

                $percentages[$att->student_id] = round(($hadirCount / $totalSavedSessions) * 100);
            }
        }

        return view('asprak.berita-acara', compact('report', 'percentages'));
    }

    // 3. Simpan / Kirim Berita Acara & Absensi
    public function update(Request $request, SessionReport $report)
    {
        $validated = $request->validate([
            'present_asprak'  => 'nullable|string',
            'notes_for_dosen' => 'nullable|string',
            'issues'          => 'nullable|string',
            'attendances'     => 'required|array',
            'attendances.*'   => 'in:H,S,I,A',
        ]);

        foreach ($validated['attendances'] as $attendanceId => $status) {
            Attendance::where('id', $attendanceId)
                ->where('report_id', $report->id)
                ->update(['status' => $status]);
        }

        $hasNotes = !empty(trim($validated['notes_for_dosen'] ?? ''));

        $report->update([
            'present_asprak'   => $validated['present_asprak'],
            'notes_for_dosen'  => $validated['notes_for_dosen'],
            'issues'           => $validated['issues'],
            'is_read_by_dosen' => $hasNotes ? false : true,
            'status'           => 'saved',
        ]);

        return redirect()->route('asprak.riwayat', ['course_id' => $report->schedule->course_id])
            ->with('success', 'Berita Acara Pekan ' . $report->material->week_number . ' berhasil disimpan (SAVED).');
    }
}