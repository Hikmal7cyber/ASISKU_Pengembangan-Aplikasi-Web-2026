<div align="center">
  <img src="public/images/logo-asisku.png" alt="Logo ASISKU" width="160" />

  <h1>ASISKU (Asisten Praktikum-Ku)</h1>
  <p>
    <strong>Sistem Informasi Manajemen Administrasi & Monitoring Praktikum Terpadu</strong><br />
    Fakultas Ilmu Komputer (FILKOM) — Universitas Brawijaya
  </p>

  <p>
    <a href="https://asiskupengembangan-aplikasi-web-2026-production.up.railway.app">
      <img src="https://img.shields.io/badge/Live_Demo-Railway-0B0D0E?style=for-the-badge&logo=railway&logoColor=white" alt="Live Demo Railway" />
    </a>
    <img src="https://img.shields.io/badge/Laravel-12-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 12" />
    <img src="https://img.shields.io/badge/PHP-8.2+-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.2+" />
    <img src="https://img.shields.io/badge/Tailwind_CSS-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white" alt="Tailwind CSS" />
    <img src="https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL" />
  </p>
</div>

---

## 📌 Latar Belakang

**ASISKU** adalah aplikasi web yang dirancang untuk memusatkan seluruh alur administrasi kegiatan praktikum di lingkungan **FILKOM UB**. Sebelumnya, pencatatan presensi praktikan, pengisian berita acara per pertemuan, distribusi RPS dan modul ajar, hingga penjadwalan pengawas UTP/UAP sering kali tersebar di berbagai dokumen terpisah. Melalui ASISKU, **Dosen Koordinator**, **Koordinator Asisten Praktikum (Co. Asprak)**, dan **Asisten Praktikum (Asprak)** dapat berkolaborasi dalam satu ekosistem terintegrasi secara *real-time*.

---

## ✨ Fitur Utama Berdasarkan Peran (Role-Based Access Control)

| Peran (Role) | Hak Akses & Fitur Utama |
| :--- | :--- |
| **Dosen Koordinator** | • Dashboard ringkasan kelas berjalan & notifikasi berita acara baru (`badgeCount`).<br>• Manajemen penuh **Jadwal Praktikum** (Tambah, Edit, Hapus kelas & *plotting* Asprak).<br>• **Monitoring** keterlaksanaan praktikum tiap pekan & pemberian **Feedback Dosen** pada berita acara.<br>• Melihat distribusi pengawas UTP/UAP & mengunduh rekap berita acara PDF. |
| **Koordinator Asprak** | • Menyunting jadwal praktikum dan memantau status pelaksanaan tiap kelas.<br>• Mengunggah & mengelola dokumen **RPS dan Bahan Ajar** mingguan.<br>• **Generator Acak Pengawas & Ruangan UTP/UAP** otomatis (berpasangan & anti-bentrok kelas sendiri). |
| **Asisten Praktikum** | • Dashboard jadwal praktikum terdekat & pengumuman tugas pengawasan UTP/UAP.<br>• Pengisian **Berita Acara** & **Presensi Praktikan** dengan kalkulasi otomatis persentase kehadiran ($\ge 80\%$ hijau, $< 80\%$ merah).<br>• Kunci akses otomatis (*time-lock*) untuk formulir berita acara UTP/UAP sebelum jam ujian dimulai.<br>• Ekspor rekap berita acara & daftar hadir resmi ke format **PDF**. |

---

## 🛠️ Tech Stack & Arsitektur

* **Backend Framework:** Laravel 12 (PHP MVC Architecture)
* **Frontend & Styling:** Laravel Blade, Tailwind CSS, Vanilla JavaScript
* **Database:** MySQL (9 tabel terelasi: `users`, `courses`, `course_schedules`, `schedule_aspraks`, `weekly_materials`, `students`, `session_reports`, `exam_proctors`, `attendances`)
* **Document Generator:** `barryvdh/laravel-dompdf`
* **Deployment & CI/CD:** GitHub + Railway Cloud (Auto-Deploy)

---

## 🔑 Akun Demo (Seeded Data)

Aplikasi dapat diakses langsung melalui tautan **[Live Deployment Railway](https://asiskupengembangan-aplikasi-web-2026-production.up.railway.app)** menggunakan kredensial pengujian berikut:

| Peran | Username | Password |
| :--- | :--- | :--- |
| **Asisten Praktikum** | `hikmal_asprak` | `password123` |
| **Dosen Koordinator** | `dosen_pemdas` | `password123` |
| **Koordinator Asprak** | `koor_pemdas` | `password123` |

---

## 🚀 Instalasi Lokal (Local Setup)

1. **Clone repositori ini:**
   ```bash
   git clone [https://github.com/Hikmal7cyber/ASISKU_Pengembangan-Aplikasi-Web-2026.git](https://github.com/Hikmal7cyber/ASISKU_Pengembangan-Aplikasi-Web-2026.git)
   cd ASISKU_Pengembangan-Aplikasi-Web-2026