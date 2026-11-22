<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Course;
use App\Models\CourseSchedule;
use App\Models\SessionReport;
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

            $reports = SessionReport::with(['schedule.course', 'material'])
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
        $now = Carbon::now('Asia/Jakarta');
        $currentTime = $now->format('H:i:s');

        if ($selectedCourseId) {
            $selectedCourse = Course::find($selectedCourseId);
            $scheduleIds = CourseSchedule::where('course_id', $selectedCourseId)
                ->pluck('id');

            $reports = SessionReport::with(['schedule.course', 'material'])
                ->whereIn('schedule_id', $scheduleIds)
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
            'now',
            'currentTime'
        ));
    }

    // 3. Detail Berita Acara (Read-Only) & Hilangkan Badge Notifikasi
    public function show(SessionReport $report)
    {
        // Tandai sudah dibaca sehingga bulatan merah di sidebar otomatis berkurang/hilang
        if (!$report->is_read_by_dosen) {
            $report->update(['is_read_by_dosen' => true]);
        }

        $report->load(['schedule.course', 'material', 'attendances.student']);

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

    // 4. Ekspor Rekap PDF untuk Asprak, Dosen, maupun Co. Asprak
    public function exportPdf(Request $request)
    {
        $courseId = $request->query('course_id');
        $course = Course::findOrFail($courseId);
        $user = Auth::user();

        if ($user->role === 'asprak') {
            $scheduleIds = $user->schedulesAsAsprak()
                ->where('course_id', $courseId)
                ->pluck('course_schedules.id');
        } elseif ($user->role === 'dosen') {
            $scheduleIds = CourseSchedule::where('dosen_id', $user->id)
                ->where('course_id', $courseId)
                ->pluck('id');
        } else {
            $scheduleIds = CourseSchedule::where('course_id', $courseId)
                ->pluck('id');
        }

        $reports = SessionReport::with(['schedule.dosen', 'material', 'attendances'])
            ->whereIn('schedule_id', $scheduleIds)
            ->get()
            ->sortBy([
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