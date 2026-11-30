<?php

namespace App\Http\Controllers;

use App\Models\CourseSchedule;
use App\Models\SessionReport;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    private function getHariIndonesia(Carbon $date): string
    {
        $days = [
            'Sunday'    => 'Minggu',
            'Monday'    => 'Senin',
            'Tuesday'   => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday'  => 'Kamis',
            'Friday'    => 'Jumat',
            'Saturday'  => 'Sabtu',
        ];

        return $days[$date->format('l')];
    }

    public function asprak()
    {
        $user = Auth::user();
        $now = Carbon::now('Asia/Jakarta');
        $todayName = $this->getHariIndonesia($now);
        $currentTime = $now->format('H:i:s');

        $schedules = $user->schedulesAsAsprak()->with('course')->get();
        $scheduleIds = $schedules->pluck('id');
        $proctoredIds = $user->proctoredReports()->pluck('session_reports.id');

        // Hitung berita acara terlewat (reguler + UTP/UAP yang waktunya sudah lewat)
        $missedReports = SessionReport::with(['schedule.course', 'material'])
            ->where(function ($query) use ($scheduleIds, $proctoredIds) {
                $query->where(function ($q) use ($scheduleIds) {
                    $q->whereIn('schedule_id', $scheduleIds)->where('is_exam_session', false);
                })->orWhereIn('id', $proctoredIds);
            })
            ->where('status', 'pending')
            ->where(function ($q) use ($now, $currentTime) {
                $q->whereDate('session_date', '<', $now->toDateString())
                  ->orWhere(function ($q2) use ($now, $currentTime) {
                      $q2->whereDate('session_date', $now->toDateString())
                         ->whereHas('schedule', fn($s) => $s->where('end_time', '<', $currentTime));
                  });
            })
            ->get();

        $missedCount = $missedReports->count();

        // Cek apakah ada tugas UTP/UAP yang sudah di-set Co. Asprak dan belum selesai
        $upcomingExamReport = SessionReport::with(['schedule.course', 'material'])
            ->whereIn('id', $proctoredIds)
            ->where('status', 'pending')
            ->orderBy('session_date')
            ->first();

        // Tentukan Praktikum Terdekat
        $todaySchedules = $schedules->where('day', $todayName)->sortBy('start_time');
        $nearestSchedule = $todaySchedules->first() ?? $schedules->first();
        $isSessionActive = false;
        $activeReport = null;

        if ($nearestSchedule && $nearestSchedule->day === $todayName) {
            if ($currentTime >= $nearestSchedule->start_time && $currentTime <= $nearestSchedule->end_time) {
                $isSessionActive = true;
            }
            $activeReport = SessionReport::where('schedule_id', $nearestSchedule->id)
                ->whereDate('session_date', $now->toDateString())
                ->first();
        }

        // Susun Riwayat Notifikasi (termasuk jadwal UTP/UAP yang baru di-set)
        $reports = SessionReport::with(['schedule.course', 'material'])
            ->where(function ($query) use ($scheduleIds, $proctoredIds) {
                $query->where(function ($q) use ($scheduleIds) {
                    $q->whereIn('schedule_id', $scheduleIds)->where('is_exam_session', false);
                })->orWhereIn('id', $proctoredIds);
            })
            ->orderByDesc('updated_at')
            ->take(6)
            ->get();

        return view('asprak.dashboard', compact(
            'user',
            'now',
            'todayName',
            'currentTime',
            'schedules',
            'nearestSchedule',
            'upcomingExamReport',
            'isSessionActive',
            'activeReport',
            'reports',
            'missedCount'
        ));
    }

    public function dosen()
    {
        $user = Auth::user();
        $now = Carbon::now('Asia/Jakarta');
        $todayName = $this->getHariIndonesia($now);
        $currentTime = $now->format('H:i:s');

        // Jadwal mata kuliah yang diampu dosen
        $schedules = CourseSchedule::with('course')
            ->where('dosen_id', $user->id)
            ->orderBy('start_time')
            ->get();

        // Kelas yang berjalan di hari ini
        $todaySchedules = $schedules->where('day', $todayName);

        // Hitung catatan asisten yang belum dibaca (badge merah Monitoring)
        $unreadNotesCount = SessionReport::whereIn('schedule_id', $schedules->pluck('id'))
            ->where('status', 'saved')
            ->where('is_read_by_dosen', false)
            ->count();

        // Riwayat pembuatan berita acara oleh asisten
        $reports = SessionReport::with(['schedule.course'])
            ->whereIn('schedule_id', $schedules->pluck('id'))
            ->where('status', 'saved')
            ->orderByDesc('updated_at')
            ->take(5)
            ->get();

        return view('dosen.dashboard', compact(
            'user',
            'now',
            'todayName',
            'currentTime',
            'schedules',
            'todaySchedules',
            'reports',
            'unreadNotesCount'
        ));
    }

    public function koor()
    {
        $user = Auth::user();
        $now = Carbon::now('Asia/Jakarta');
        $todayName = $this->getHariIndonesia($now);
        $currentTime = $now->format('H:i:s');

        // Co. Asprak memantau seluruh jadwal mata kuliah terkait
        $schedules = CourseSchedule::with('course')
            ->orderBy('start_time')
            ->get();

        $todaySchedules = $schedules->where('day', $todayName);

        // Hitung catatan asisten yang belum dibaca (badge merah Monitoring)
        $unreadNotesCount = SessionReport::whereIn('schedule_id', $schedules->pluck('id'))
            ->where('status', 'saved')
            ->where('is_read_by_dosen', false)
            ->count();

        // Riwayat pembuatan berita acara
        $reports = SessionReport::with(['schedule.course'])
            ->whereIn('schedule_id', $schedules->pluck('id'))
            ->where('status', 'saved')
            ->orderByDesc('updated_at')
            ->take(5)
            ->get();

        return view('koor.dashboard', compact(
            'user',
            'now',
            'todayName',
            'currentTime',
            'schedules',
            'todaySchedules',
            'reports',
            'unreadNotesCount'
        ));
    }
}