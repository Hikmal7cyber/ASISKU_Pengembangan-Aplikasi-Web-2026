<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Course;
use App\Models\CourseSchedule;
use App\Models\SessionReport;
use App\Models\WeeklyMaterial;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MonitoringController extends Controller
{
    // 1. Halaman Monitoring untuk Dosen Koordinator
    public function dosenIndex(Request $request)
    {
        $courses = Course::all();
        $selectedCourseId = $request->query('course_id');
        $selectedCourse = null;
        $reports = collect();
        $now = Carbon::now('Asia/Jakarta');
        $currentTime = $now->format('H:i:s');

        if ($selectedCourseId) {
            $selectedCourse = Course::find($selectedCourseId);
            $scheduleIds = CourseSchedule::where('dosen_id', Auth::id())
                ->where('course_id', $selectedCourseId)
                ->pluck('id');

            $reports = SessionReport::with(['schedule.course', 'material', 'proctors'])
                ->whereIn('schedule_id', $scheduleIds)
                ->get()
                ->sortBy([
                    fn($a, $b) => $a->material->week_number <=> $b->material->week_number,
                    fn($a, $b) => $a->schedule->class_name <=> $b->schedule->class_name,
                ]);
        }

        return view('dosen.monitoring', compact(
            'courses',
            'selectedCourseId',
            'selectedCourse',
            'reports',
            'now',
            'currentTime'
        ));
    }

    // 2. Halaman Monitoring untuk Koordinator Asprak (Dilengkapi Pengacakan Pengawas UTP/UAP)
    public function koorIndex(Request $request)
    {
        $courses = Course::all();
        $selectedCourseId = $request->query('course_id');
        $selectedCourse = null;
        $reports = collect();
        $materials = collect();
        $now = Carbon::now('Asia/Jakarta');
        $currentTime = $now->format('H:i:s');

        if ($selectedCourseId) {
            $selectedCourse = Course::find($selectedCourseId);
            $schedules = CourseSchedule::where('course_id', $selectedCourseId)->get();
            $materials = WeeklyMaterial::where('course_id', $selectedCourseId)
                ->orderBy('week_number')
                ->get();

            // Pastikan setiap kelas & pekan sudah memiliki baris report
            foreach ($schedules as $sch) {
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

            $reports = SessionReport::with(['schedule.course', 'material', 'proctors'])
                ->whereIn('schedule_id', $schedules->pluck('id'))
                ->get()
                ->sortBy([
                    fn($a, $b) => $a->material->week_number <=> $b->material->week_number,
                    fn($a, $b) => $a->schedule->class_name <=> $b->schedule->class_name,
                ]);
        }

        return view('koor.monitoring', compact(
            'courses',
            'selectedCourseId',
            'selectedCourse',
            'reports',
            'materials',
            'now',
            'currentTime'
        ));
    }

    // Acak Pengawas UTP/UAP oleh Co. Asprak
    public function randomizeExamProctors(Request $request)
    {
        $validated = $request->validate([
            'course_id'         => 'required|exists:courses,id',
            'material_id'       => 'required|exists:weekly_materials,id',
            'proctors_per_room' => 'required|integer|min:1|max:5',
        ]);

        $schedules = CourseSchedule::with('aspraks')
            ->where('course_id', $validated['course_id'])
            ->get();

        // Kumpulkan seluruh asprak yang terdaftar pada mata kuliah ini lalu acak urutannya
        $allAspraks = $schedules->pluck('aspraks')->flatten()->unique('id')->shuffle()->values();

        if ($allAspraks->isEmpty()) {
            return back()->with('error', 'Belum ada asisten praktikum yang di-assign pada mata kuliah ini.');
        }

        $totalAspraks = $allAspraks->count();
        $pointer = 0;

        foreach ($schedules as $schedule) {
            $report = SessionReport::firstOrCreate(
                [
                    'schedule_id' => $schedule->id,
                    'material_id' => $validated['material_id'],
                ],
                [
                    'session_date' => Carbon::now('Asia/Jakarta')->toDateString(),
                    'status'       => 'pending',
                ]
            );

            $assignedIds = [];
            for ($i = 0; $i < $validated['proctors_per_room']; $i++) {
                $assignedIds[] = $allAspraks[$pointer % $totalAspraks]->id;
                $pointer++;
            }

            $report->update(['is_exam_session' => true]);
            $report->proctors()->sync(array_unique($assignedIds));
        }

        return redirect()->route('koor.monitoring', ['course_id' => $validated['course_id']])
            ->with('success', 'Pengawas UTP/UAP berhasil diacak dan ditetapkan ke seluruh kelas.');
    }

    // 3. Detail Berita Acara (Read-Only & Form Feedback Dosen)
    public function show(SessionReport $report)
    {
        if (!$report->is_read_by_dosen) {
            $report->update(['is_read_by_dosen' => true]);
        }

        $report->load(['schedule.course', 'proctors', 'material', 'attendances.student']);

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

        return view('shared.berita-acara-detail', compact('report', 'percentages'));
    }

    // Simpan Feedback Dosen pada Berita Acara
    public function storeFeedback(Request $request, SessionReport $report)
    {
        $validated = $request->validate([
            'dosen_feedback' => 'required|string|max:2000',
        ]);

        $report->update([
            'dosen_feedback'   => $validated['dosen_feedback'],
            'is_read_by_dosen' => true,
        ]);

        return back()->with('success', 'Feedback dosen berhasil dikirim dan dapat dilihat oleh Asisten Praktikum.');
    }

    // 4. Ekspor Rekap PDF
    public function exportPdf(Request $request)
    {
        $courseId = $request->query('course_id');
        $course = Course::findOrFail($courseId);
        $user = Auth::user();

        if ($user->role === 'asprak') {
            $regularScheduleIds = $user->schedulesAsAsprak()
                ->where('course_id', $courseId)
                ->pluck('course_schedules.id');
            $proctoredReportIds = $user->proctoredReports()
                ->whereHas('schedule', fn($q) => $q->where('course_id', $courseId))
                ->pluck('session_reports.id');

            $reports = SessionReport::with(['schedule.dosen', 'material', 'attendances'])
                ->where(function ($q) use ($regularScheduleIds, $proctoredReportIds) {
                    $q->where(function ($sub) use ($regularScheduleIds) {
                        $sub->whereIn('schedule_id', $regularScheduleIds)->where('is_exam_session', false);
                    })->orWhereIn('id', $proctoredReportIds);
                })
                ->get();
        } elseif ($user->role === 'dosen') {
            $scheduleIds = CourseSchedule::where('dosen_id', $user->id)
                ->where('course_id', $courseId)
                ->pluck('id');
            $reports = SessionReport::with(['schedule.dosen', 'material', 'attendances'])
                ->whereIn('schedule_id', $scheduleIds)
                ->get();
        } else {
            $scheduleIds = CourseSchedule::where('course_id', $courseId)->pluck('id');
            $reports = SessionReport::with(['schedule.dosen', 'material', 'attendances'])
                ->whereIn('schedule_id', $scheduleIds)
                ->get();
        }

        $reports = $reports->sortBy([
            fn($a, $b) => $a->material->week_number <=> $b->material->week_number,
            fn($a, $b) => $a->schedule->class_name <=> $b->schedule->class_name,
        ]);

        $pdf = Pdf::loadView('pdf.rekap-berita-acara', [
            'course'      => $course,
            'reports'     => $reports,
            'generatedBy' => $user,
            'printedAt'   => Carbon::now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y, H:i'),
        ])->setPaper('a4', 'portrait');

        $fileName = 'Rekap_Berita_Acara_' . str_replace(' ', '_', $course->name) . '.pdf';
        return $pdf->download($fileName);
    }
}