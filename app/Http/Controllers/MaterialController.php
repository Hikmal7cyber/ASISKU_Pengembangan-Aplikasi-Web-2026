<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseSchedule;
use App\Models\SessionReport;
use App\Models\WeeklyMaterial;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class MaterialController extends Controller
{
    // 1. Halaman RPS & Bahan Ajar untuk Asisten Praktikum
    public function asprakIndex(Request $request)
    {
        $user = Auth::user();
        $courses = $user->schedulesAsAsprak()
            ->with('course')
            ->get()
            ->pluck('course')
            ->unique('id')
            ->values();

        $selectedCourseId = $request->query('course_id');
        $selectedCourse = null;
        $materials = collect();
        $classNames = '-';

        if ($selectedCourseId) {
            $selectedCourse = Course::find($selectedCourseId);
            $materials = WeeklyMaterial::where('course_id', $selectedCourseId)
                ->orderBy('week_number')
                ->get();

            $classes = $user->schedulesAsAsprak()
                ->where('course_id', $selectedCourseId)
                ->pluck('class_name')
                ->unique()
                ->toArray();

            $classNames = !empty($classes) ? implode(', ', $classes) : '-';
        }

        return view('asprak.rps', compact(
            'courses',
            'selectedCourseId',
            'selectedCourse',
            'materials',
            'classNames'
        ));
    }

    // 2. Halaman RPS & Bahan Ajar (serta Pengaturan Jadwal UTP/UAP) untuk Koordinator Asprak
    public function koorIndex(Request $request)
    {
        $courses = Course::all();
        $selectedCourseId = $request->query('course_id');
        $scheduleType = $request->query('type', 'harian'); // 'harian' atau 'ujian'

        $selectedCourse = null;
        $materials = collect();
        $examMaterials = collect();
        $examReports = collect();

        if ($selectedCourseId) {
            $selectedCourse = Course::find($selectedCourseId);
            $materials = WeeklyMaterial::where('course_id', $selectedCourseId)
                ->orderBy('week_number')
                ->get();

            $examMaterials = $materials->filter(function ($mat) {
                return stripos($mat->topic, 'UTP') !== false || stripos($mat->topic, 'UAP') !== false;
            })->values();

            if ($scheduleType === 'ujian') {
                $schedules = CourseSchedule::where('course_id', $selectedCourseId)->get();
                $nowDate = Carbon::now('Asia/Jakarta')->toDateString();

                // Pastikan setiap kelas memiliki baris report untuk setiap materi UTP/UAP
                foreach ($schedules as $sch) {
                    foreach ($examMaterials as $emat) {
                        SessionReport::firstOrCreate(
                            [
                                'schedule_id' => $sch->id,
                                'material_id' => $emat->id,
                            ],
                            [
                                'session_date'    => $nowDate,
                                'status'          => 'pending',
                                'is_exam_session' => true,
                                'exam_room'       => $sch->room,
                                'exam_start_time' => $sch->start_time,
                                'exam_end_time'   => $sch->end_time,
                            ]
                        );
                    }
                }

                $examReports = SessionReport::with(['schedule', 'material', 'proctors'])
                    ->whereIn('schedule_id', $schedules->pluck('id'))
                    ->whereIn('material_id', $examMaterials->pluck('id'))
                    ->get()
                    ->sortBy([
                        fn($a, $b) => $a->material->week_number <=> $b->material->week_number,
                        fn($a, $b) => $a->schedule->class_name <=> $b->schedule->class_name,
                    ]);
            }
        }

        return view('koor.rps', compact(
            'courses',
            'selectedCourseId',
            'scheduleType',
            'selectedCourse',
            'materials',
            'examMaterials',
            'examReports'
        ));
    }

    // Upload / Update File RPS oleh Co. Asprak
    public function uploadRps(Request $request, Course $course)
    {
        $request->validate([
            'rps_file' => 'required|mimes:pdf|max:10240',
        ]);

        if ($course->rps_file && Storage::disk('public')->exists($course->rps_file)) {
            Storage::disk('public')->delete($course->rps_file);
        }

        $path = $request->file('rps_file')->store('rps', 'public');
        $course->update(['rps_file' => $path]);

        return redirect()->route('koor.rps', ['course_id' => $course->id, 'type' => 'harian'])
            ->with('success', 'File RPS berhasil diunggah.');
    }

    // Tambah Materi Pekanan Baru oleh Co. Asprak
    public function storeMaterial(Request $request)
    {
        $validated = $request->validate([
            'course_id'     => 'required|exists:courses,id',
            'week_number'   => 'required|integer|min:1',
            'topic'         => 'required|string|max:255',
            'material_file' => 'nullable|mimes:pdf|max:10240',
        ]);

        $path = null;
        if ($request->hasFile('material_file')) {
            $path = $request->file('material_file')->store('materials', 'public');
        }

        WeeklyMaterial::create([
            'course_id'     => $validated['course_id'],
            'week_number'   => $validated['week_number'],
            'topic'         => $validated['topic'],
            'material_file' => $path,
        ]);

        return redirect()->route('koor.rps', ['course_id' => $validated['course_id'], 'type' => 'harian'])
            ->with('success', 'Materi pekan baru berhasil ditambahkan.');
    }

    // Edit Materi & Ganti File PDF oleh Co. Asprak
    public function updateMaterial(Request $request, WeeklyMaterial $material)
    {
        $validated = $request->validate([
            'week_number'   => 'required|integer|min:1',
            'topic'         => 'required|string|max:255',
            'material_file' => 'nullable|mimes:pdf|max:10240',
        ]);

        $path = $material->material_file;
        if ($request->hasFile('material_file')) {
            if ($path && Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
            $path = $request->file('material_file')->store('materials', 'public');
        }

        $material->update([
            'week_number'   => $validated['week_number'],
            'topic'         => $validated['topic'],
            'material_file' => $path,
        ]);

        return redirect()->route('koor.rps', ['course_id' => $material->course_id, 'type' => 'harian'])
            ->with('success', 'Materi Pekan ' . $material->week_number . ' berhasil diperbarui.');
    }

    // Hapus Materi Pekanan oleh Co. Asprak
    public function destroyMaterial(WeeklyMaterial $material)
    {
        $courseId = $material->course_id;

        if ($material->material_file && Storage::disk('public')->exists($material->material_file)) {
            Storage::disk('public')->delete($material->material_file);
        }

        $material->delete();

        return redirect()->route('koor.rps', ['course_id' => $courseId, 'type' => 'harian'])
            ->with('success', 'Materi berhasil dihapus.');
    }

    // Edit Tanggal & Jam Pelaksanaan UTP / UAP
    public function updateExamSchedule(Request $request, SessionReport $report)
    {
        $validated = $request->validate([
            'session_date'    => 'required|date',
            'exam_start_time' => 'required',
            'exam_end_time'   => 'required',
            'exam_room'       => 'required|string|max:20',
        ]);

        $report->update([
            'session_date'    => $validated['session_date'],
            'exam_start_time' => $validated['exam_start_time'],
            'exam_end_time'   => $validated['exam_end_time'],
            'exam_room'       => $validated['exam_room'],
            'is_exam_session' => true,
        ]);

        return redirect()->route('koor.rps', [
            'course_id' => $report->schedule->course_id,
            'type'      => 'ujian',
        ])->with('success', 'Jadwal UTP/UAP kelas ' . $report->schedule->class_name . ' berhasil diperbarui.');
    }

    // Acak Pengawas UTP/UAP (Partner Tetap, 1 Tim = 1 Kelas, Ruangan G1.1 - G1.6 Ikut Diacak)
    public function randomizeExamProctors(Request $request)
    {
        $validated = $request->validate([
            'course_id'       => 'required|exists:courses,id',
            'material_id'     => 'required|exists:weekly_materials,id',
            'session_date'    => 'required|date',
            'exam_start_time' => 'required',
            'exam_end_time'   => 'required',
        ]);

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

        // Acak pasangan tim tanpa memisahkan partner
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
                    'session_date' => $validated['session_date'],
                    'status'       => 'pending',
                ]
            );

            $report->update([
                'session_date'    => $validated['session_date'],
                'exam_start_time' => $validated['exam_start_time'],
                'exam_end_time'   => $validated['exam_end_time'],
                'is_exam_session' => true,
                'exam_room'       => $availableRooms[$index],
            ]);

            $report->proctors()->sync($shuffledTeams[$index]['members']);
        }

        return redirect()->route('koor.rps', [
            'course_id' => $validated['course_id'],
            'type'      => 'ujian',
        ])->with('success', 'Jadwal serentak, pasangan pengawas UTP/UAP, dan ruangan (G1.1 - G1.6) berhasil ditetapkan.');
    }
}