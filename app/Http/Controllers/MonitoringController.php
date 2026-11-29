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

    // 2. Halaman Monitoring untuk Koordinator Asprak
    public function koorIndex(Request $request)
    {
        $courses = Course::all();
        $selectedCourseId = $request->query('course_id');
        $selectedCourse = null;
        $reports = collect();
        $examMaterials = collect();
        $now = Carbon::now('Asia/Jakarta');
        $currentTime = $now->format('H:i:s');

        if ($selectedCourseId) {
            $selectedCourse = Course::find($selectedCourseId);
            $schedules = CourseSchedule::where('course_id', $selectedCourseId)->get();
            $materials = WeeklyMaterial::where('course_id', $selectedCourseId)
                ->orderBy('week_number')
                ->get();

            // Filter hanya materi yang mengandung keterangan UTP atau UAP
            $examMaterials = $materials->filter(function ($mat) {
                return stripos($mat->topic, 'UTP') !== false || stripos($mat->topic, 'UAP') !== false;
            })->values();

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
            'examMaterials',
            'now',
            'currentTime'
        ));
    }

    // Acak Pengawas UTP/UAP (Partner Tetap, 1 Tim = 1 Kelas, Ruangan G1.1 - G1.6 Ikut Diacak)
    public function randomizeExamProctors(Request $request)
    {
        $validated = $request->validate([
            'course_id'   => 'required|exists:courses,id',
            'material_id' => 'required|exists:weekly_materials,id',
        ]);

        // Pastikan sesi yang dipilih benar-benar memiliki keterangan UTP atau UAP
        $material = WeeklyMaterial::findOrFail($validated['material_id']);
        if (stripos($material->topic, 'UTP') === false && stripos($material->topic, 'UAP') === false) {
            return back()->with('error', 'Pengacakan hanya diperbolehkan untuk sesi yang memiliki keterangan UTP atau UAP.');
        }

        $schedules = CourseSchedule::with('aspraks')
            ->where('course_id', $validated['course_id'])
            ->get()
            ->values();

        if ($schedules->isEmpty()) {
            return back()->with('error', 'Belum ada kelas praktikum pada mata kuliah ini.');
        }

        // Bentuk pasangan tim tetap berdasarkan plotting asprak di tiap kelas
        $partnerTeams = [];
        $assignedUserIds = [];

        foreach ($schedules as $sch) {
            $team = $sch->aspraks->filter(fn($u) => !in_array($u->id, $assignedUserIds))->values();
            if ($team->isEmpty()) {
                return back()->with('error', 'Setiap kelas harus memiliki pasangan asisten praktikum yang unik karena ujian dilaksanakan serentak (1 orang tepat 1 kelas).');
            }
            foreach ($team as $member) {
                $assignedUserIds[] = $member->id;
            }
            $partnerTeams[] = [
                'origin_schedule_id' => $sch->id,
                'members'            => $team->pluck('id')->toArray(),
            ];
        }

        $classCount = $schedules->count();

        // Acak pasangan tim tanpa memisahkan partner dan usahakan tidak menjaga kelas asalnya sendiri (derangement)
        $shuffledTeams = collect($partnerTeams)->shuffle()->values();
        if ($classCount > 1) {
            $attempts = 0;
            while ($attempts < 25) {
                $hasSameOrigin = false;
                for ($i = 0; $i < $classCount; $i++) {
                    if ($shuffledTeams[$i]['origin_schedule_id'] === $schedules[$i]->id) {
                        $hasSameOrigin = true;
                        break;
                    }
                }
                if (!$hasSameOrigin) {
                    break;
                }
                $shuffledTeams = collect($partnerTeams)->shuffle()->values();
                $attempts++;
            }
        }

        // Acak ruangan praktikum G1.1 s/d G1.6
        $availableRooms = collect(['G1.1', 'G1.2', 'G1.3', 'G1.4', 'G1.5', 'G1.6'])->shuffle()->values();
        if ($classCount > $availableRooms->count()) {
            return back()->with('error', 'Jumlah kelas melebihi jumlah ruangan yang tersedia (G1.1 - G1.6).');
        }

        foreach ($schedules as $index => $schedule) {
            $report = SessionReport::firstOrCreate(
                [
                    'schedule_id' => $schedule->id,
                    'material_id' => $material->id,
                ],
                [
                    'session_date' => Carbon::now('Asia/Jakarta')->toDateString(),
                    'status'       => 'pending',
                ]
            );

            $report->update([
                'is_exam_session' => true,
                'exam_room'       => $availableRooms[$index],
            ]);

            $report->proctors()->sync($shuffledTeams[$index]['members']);
        }

        return redirect()->route('koor.monitoring', ['course_id' => $validated['course_id']])
            ->with('success', 'Pasangan pengawas UTP/UAP dan ruangan (G1.1 - G1.6) berhasil diacak secara serentak.');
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