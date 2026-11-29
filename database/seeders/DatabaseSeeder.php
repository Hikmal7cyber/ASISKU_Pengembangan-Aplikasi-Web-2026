<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Course;
use App\Models\CourseSchedule;
use App\Models\SessionReport;
use App\Models\Student;
use App\Models\User;
use App\Models\WeeklyMaterial;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password123');

        // 1. Akun Dosen & Koordinator Asprak
        $dosen = User::create([
            'name'     => 'Dr. Budi Santoso, S.Kom., M.Kom.',
            'username' => 'dosen_pemdas',
            'nim_nip'  => '198504122010121002',
            'role'     => 'dosen',
            'password' => $password,
        ]);

        User::create([
            'name'     => 'Rizky Pratama',
            'username' => 'koor_pemdas',
            'nim_nip'  => '235150700111001',
            'role'     => 'koor_asprak',
            'password' => $password,
        ]);

        // 2. 4 Pasang Asisten Praktikum (Total 8 Asprak)
        // Pasangan 1 (Kelas TI-A)
        $asprak1 = User::create([
            'name'     => 'Muhammad Hikmal Al-Ghifary',
            'username' => 'hikmal_asprak',
            'nim_nip'  => '255150700111030',
            'role'     => 'asprak',
            'password' => $password,
        ]);
        $asprak2 = User::create([
            'name'     => 'Siti Aminah',
            'username' => 'siti_asprak',
            'nim_nip'  => '245150700111015',
            'role'     => 'asprak',
            'password' => $password,
        ]);

        // Pasangan 2 (Kelas TI-B)
        $asprak3 = User::create([
            'name'     => 'Ahmad Fauzi',
            'username' => 'ahmad_asprak',
            'nim_nip'  => '245150700111022',
            'role'     => 'asprak',
            'password' => $password,
        ]);
        $asprak4 = User::create([
            'name'     => 'Nadia Putri Lestari',
            'username' => 'nadia_asprak',
            'nim_nip'  => '245150700111025',
            'role'     => 'asprak',
            'password' => $password,
        ]);

        // Pasangan 3 (Kelas TI-C)
        $asprak5 = User::create([
            'name'     => 'Dimas Aditya Saputra',
            'username' => 'dimas_asprak',
            'nim_nip'  => '245150700111031',
            'role'     => 'asprak',
            'password' => $password,
        ]);
        $asprak6 = User::create([
            'name'     => 'Aulia Rahmawati',
            'username' => 'aulia_asprak',
            'nim_nip'  => '245150700111034',
            'role'     => 'asprak',
            'password' => $password,
        ]);

        // Pasangan 4 (Cadangan / Siap di-assign ke kelas lain)
        User::create([
            'name'     => 'Fajar Nugroho',
            'username' => 'fajar_asprak',
            'nim_nip'  => '245150700111040',
            'role'     => 'asprak',
            'password' => $password,
        ]);
        User::create([
            'name'     => 'intan Permatasari',
            'username' => 'intan_asprak',
            'nim_nip'  => '245150700111042',
            'role'     => 'asprak',
            'password' => $password,
        ]);

        // 3. Mata Kuliah
        $pemdas = Course::create([
            'code' => 'CIF61002',
            'name' => 'Pemrograman Dasar',
        ]);

        // 4. 3 Jadwal Kelas (Masing-masing 1 Pasang Partner Tetap)
        $jadwalA = CourseSchedule::create([
            'course_id'  => $pemdas->id,
            'dosen_id'   => $dosen->id,
            'class_name' => 'TI-A',
            'day'        => 'Senin',
            'start_time' => '08:00:00',
            'end_time'   => '09:40:00',
            'room'       => 'G1.1',
        ]);
        $jadwalA->aspraks()->attach([$asprak1->id, $asprak2->id]);

        $jadwalB = CourseSchedule::create([
            'course_id'  => $pemdas->id,
            'dosen_id'   => $dosen->id,
            'class_name' => 'TI-B',
            'day'        => 'Selasa',
            'start_time' => '10:00:00',
            'end_time'   => '11:40:00',
            'room'       => 'G1.2',
        ]);
        $jadwalB->aspraks()->attach([$asprak3->id, $asprak4->id]);

        $jadwalC = CourseSchedule::create([
            'course_id'  => $pemdas->id,
            'dosen_id'   => $dosen->id,
            'class_name' => 'TI-C',
            'day'        => 'Rabu',
            'start_time' => '13:00:00',
            'end_time'   => '14:40:00',
            'room'       => 'G1.3',
        ]);
        $jadwalC->aspraks()->attach([$asprak5->id, $asprak6->id]);

        // 5. Materi Pekanan (Termasuk Sesi UTP & UAP)
        $mat1 = WeeklyMaterial::create(['course_id' => $pemdas->id, 'week_number' => 1, 'topic' => 'Flowchart & Algoritma']);
        $mat2 = WeeklyMaterial::create(['course_id' => $pemdas->id, 'week_number' => 2, 'topic' => 'Seleksi Kondisi']);
        $mat3 = WeeklyMaterial::create(['course_id' => $pemdas->id, 'week_number' => 3, 'topic' => 'Perulangan']);
        $mat4 = WeeklyMaterial::create(['course_id' => $pemdas->id, 'week_number' => 4, 'topic' => 'UTP - Ujian Tengah Praktikum']);
        $mat5 = WeeklyMaterial::create(['course_id' => $pemdas->id, 'week_number' => 5, 'topic' => 'Array 1 Dimensi']);
        $mat6 = WeeklyMaterial::create(['course_id' => $pemdas->id, 'week_number' => 6, 'topic' => 'UAP - Ujian Akhir Praktikum']);

        // 6. Data Mahasiswa Praktikan untuk Kelas TI-A, TI-B, dan TI-C
        foreach (['TI-A' => '01', 'TI-B' => '02', 'TI-C' => '03'] as $kelas => $kode) {
            for ($i = 1; $i <= 5; $i++) {
                Student::create([
                    'nim'        => '25515070' . $kode . '110' . $i,
                    'name'       => 'Mahasiswa ' . $kelas . ' #' . $i,
                    'class_name' => $kelas,
                ]);
            }
        }

        // 7. Contoh Berita Acara Awal untuk Kelas TI-A
        $now = Carbon::now('Asia/Jakarta');

        $rep1 = SessionReport::create([
            'schedule_id'      => $jadwalA->id,
            'material_id'      => $mat1->id,
            'session_date'     => $now->copy()->subWeeks(2)->toDateString(),
            'present_asprak'   => "Muhammad Hikmal Al-Ghifary (255150700111030)\nSiti Aminah (245150700111015)",
            'notes_for_dosen'  => 'Praktikum berjalan lancar.',
            'is_read_by_dosen' => true,
            'status'           => 'saved',
        ]);

        $rep2 = SessionReport::create([
            'schedule_id'      => $jadwalA->id,
            'material_id'      => $mat2->id,
            'session_date'     => $now->copy()->subWeek()->toDateString(),
            'present_asprak'   => "Muhammad Hikmal Al-Ghifary (255150700111030)\nSiti Aminah (245150700111015)",
            'notes_for_dosen'  => 'Ada 1 praktikan izin sakit dan proyektor sempat berkedip.',
            'is_read_by_dosen' => false,
            'status'           => 'saved',
        ]);

        // Pekan 3 terlewat (memicu notif merah di sidebar asprak & baris soft red)
        $rep3 = SessionReport::create([
            'schedule_id'  => $jadwalA->id,
            'material_id'  => $mat3->id,
            'session_date' => $now->copy()->subDays(2)->toDateString(),
            'status'       => 'pending',
        ]);

        // Isi data kehadiran awal untuk rep1, rep2, rep3
        $studentsA = Student::where('class_name', 'TI-A')->get();
        foreach ([$rep1, $rep2, $rep3] as $rep) {
            foreach ($studentsA as $st) {
                Attendance::create([
                    'report_id'  => $rep->id,
                    'student_id' => $st->id,
                    'status'     => 'H',
                ]);
            }
        }
    }
}