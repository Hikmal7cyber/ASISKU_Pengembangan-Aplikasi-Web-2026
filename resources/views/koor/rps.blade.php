@extends('layouts.app')

@section('title', 'Kelola RPS & Bahan Ajar - ASISKU')
@section('header_title', 'RPS & BAHAN AJAR')

@section('content')
<div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-7">

    @if(session('success'))
        <div class="mb-5 p-3.5 rounded-xl bg-green-50 border border-green-200 text-green-700 text-xs font-semibold">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="mb-5 p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-600 text-xs font-semibold">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mb-5 p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-600 text-xs font-semibold">
            {{ $errors->first() }}
        </div>
    @endif

    <!-- 2 Dropdown Filter: Mata Kuliah & Jenis Jadwal (Harian / UTP-UAP) -->
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <form method="GET" action="{{ route('koor.rps') }}" class="flex flex-wrap items-center gap-3 w-full max-w-xl">
            <select name="course_id" onchange="this.form.submit()"
                    class="w-full sm:w-56 px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 bg-white focus:outline-none focus:border-[#08244B]">
                <option value="">Mata Kuliah</option>
                @foreach($courses as $course)
                    <option value="{{ $course->id }}" {{ $selectedCourseId == $course->id ? 'selected' : '' }}>
                        {{ $course->name }}
                    </option>
                @endforeach
            </select>

            @if($selectedCourseId)
                <select name="type" onchange="this.form.submit()"
                        class="w-full sm:w-52 px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold text-[#08244B] bg-white focus:outline-none focus:border-[#08244B]">
                    <option value="harian" {{ $scheduleType === 'harian' ? 'selected' : '' }}>Jadwal Harian</option>
                    <option value="ujian" {{ $scheduleType === 'ujian' ? 'selected' : '' }}>Jadwal UTP / UAP</option>
                </select>
            @endif
        </form>

        @if($selectedCourseId && $selectedCourse && $scheduleType === 'ujian')
            <button type="button" onclick="document.getElementById('modalRandomPengawas').classList.remove('hidden')"
                    class="px-5 py-2.5 rounded-xl bg-[#F97316] hover:bg-orange-600 text-white text-xs font-bold shadow transition cursor-pointer">
                Acak Pengawas UTP/UAP
            </button>
        @endif
    </div>

    @if(!$selectedCourseId || !$selectedCourse)
        <div class="py-16 text-center text-sm font-medium text-slate-400">
            belum ada mata kuliah dipilih
        </div>

    @elseif($scheduleType === 'harian')
        <!-- ========================================================= -->
        <!-- TAMPILAN 1: JADWAL HARIAN (RPS & BAHAN AJAR PEKANAN)      -->
        <!-- ========================================================= -->
        <div class="bg-[#08244B] rounded-2xl px-7 py-4 mb-6 flex flex-wrap items-center justify-between gap-4 text-white shadow">
            <div>
                <h2 class="text-sm md:text-base font-extrabold">
                    Rencana Pembelajaran Semester (RPS)
                </h2>
                @if($selectedCourse->rps_file)
                    <a href="{{ asset('storage/' . $selectedCourse->rps_file) }}" target="_blank"
                       class="text-[11px] text-orange-300 underline hover:text-orange-200">
                        Lihat File RPS Saat Ini (PDF)
                    </a>
                @else
                    <p class="text-[11px] text-slate-300 italic">Belum ada file RPS diunggah</p>
                @endif
            </div>

            <button type="button" onclick="document.getElementById('modalRps').classList.remove('hidden')"
                    class="px-7 py-2 rounded-xl bg-white hover:bg-slate-100 text-[#08244B] text-xs font-extrabold shadow transition cursor-pointer">
                {{ $selectedCourse->rps_file ? 'Ganti RPS' : 'Tambah' }}
            </button>
        </div>

        <div class="flex justify-end mb-4">
            <button type="button" onclick="document.getElementById('modalTambahMateri').classList.remove('hidden')"
                    class="px-5 py-2 rounded-xl bg-[#08244B] hover:bg-[#0d3366] text-white text-xs font-bold shadow transition cursor-pointer">
                Tambah +
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse border border-slate-400 text-xs text-center">
                <thead>
                    <tr class="bg-slate-300 text-slate-800 font-bold">
                        <th class="border border-slate-400 py-3 px-3 w-16">Pekan</th>
                        <th class="border border-slate-400 py-3 px-4">Mata Kuliah</th>
                        <th class="border border-slate-400 py-3 px-4">Materi</th>
                        <th class="border border-slate-400 py-3 px-3 w-20">Kelas</th>
                        <th class="border border-slate-400 py-3 px-4 w-64">Bahan Ajar</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($materials as $mat)
                        <tr class="bg-white">
                            <td class="border border-slate-400 py-3 px-3 font-semibold">{{ $mat->week_number }}</td>
                            <td class="border border-slate-400 py-3 px-4">{{ $selectedCourse->name }}</td>
                            <td class="border border-slate-400 py-3 px-4">{{ $mat->topic }}</td>
                            <td class="border border-slate-400 py-3 px-3 font-semibold">All</td>
                            <td class="border border-slate-400 py-2.5 px-3">
                                <div class="flex items-center justify-center gap-2 flex-wrap">
                                    @if($mat->material_file)
                                        <a href="{{ asset('storage/' . $mat->material_file) }}" target="_blank"
                                           class="text-[#08244B] font-bold underline mr-1">PDF</a>
                                    @else
                                        <span class="text-slate-400 italic mr-1">Kosong</span>
                                    @endif

                                    <button type="button"
                                            onclick="openEditMaterialModal({{ $mat->id }}, {{ $mat->week_number }}, '{{ addslashes($mat->topic) }}')"
                                            class="px-3 py-1 rounded-lg bg-[#F97316] hover:bg-orange-600 text-white text-[11px] font-bold cursor-pointer">
                                        Edit ✎
                                    </button>

                                    <button type="button"
                                            onclick="openDeleteMaterialModal({{ $mat->id }}, {{ $mat->week_number }}, '{{ addslashes($mat->topic) }}')"
                                            class="px-3 py-1 rounded-lg bg-red-600 hover:bg-red-700 text-white text-[11px] font-bold cursor-pointer">
                                        Delete 🗑
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="border border-slate-400 py-6 text-slate-400">
                                Belum ada materi pekanan. Klik <strong>Tambah +</strong> untuk menambahkan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    @else
        <!-- ========================================================= -->
        <!-- TAMPILAN 2: JADWAL UTP / UAP (WAKTU, RUANG & PENGAWAS)    -->
        <!-- ========================================================= -->
        <div class="bg-[#08244B] rounded-2xl px-7 py-4 mb-6 text-white shadow">
            <h2 class="text-sm md:text-base font-extrabold">
                Pengaturan Jadwal & Pengawas UTP / UAP - {{ $selectedCourse->name }}
            </h2>
            <p class="text-[11px] text-slate-200 mt-0.5">
                Atur tanggal & jam pelaksanaan ujian per kelas, serta gunakan tombol <strong>Acak Pengawas UTP/UAP</strong> untuk mengacak pasangan pengawas dan ruangan (G1.1 - G1.6).
            </p>
        </div>

        @if($examMaterials->isEmpty())
            <div class="py-12 text-center text-xs text-slate-500 border border-dashed border-slate-300 rounded-xl">
                Belum ada sesi dengan keterangan <strong>UTP</strong> atau <strong>UAP</strong>. Silakan tambahkan terlebih dahulu pada pilihan <strong>Jadwal Harian</strong>.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full border-collapse border border-slate-400 text-xs text-center">
                    <thead>
                        <tr class="bg-slate-300 text-slate-800 font-bold">
                            <th class="border border-slate-400 py-3 px-3 w-16">Pekan</th>
                            <th class="border border-slate-400 py-3 px-4">Sesi Ujian</th>
                            <th class="border border-slate-400 py-3 px-3 w-20">Kelas</th>
                            <th class="border border-slate-400 py-3 px-4">Tanggal & Jam Ujian</th>
                            <th class="border border-slate-400 py-3 px-3 w-20">Ruang</th>
                            <th class="border border-slate-400 py-3 px-4">Pengawas (Partner Tetap)</th>
                            <th class="border border-slate-400 py-3 px-3 w-32">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($examReports as $erep)
                            @php
                                $startT = substr($erep->exam_start_time ?? $erep->schedule->start_time, 0, 5);
                                $endT   = substr($erep->exam_end_time ?? $erep->schedule->end_time, 0, 5);
                                $roomUjian = $erep->exam_room ?? $erep->schedule->room;
                            @endphp
                            <tr class="bg-white">
                                <td class="border border-slate-400 py-3 px-3 font-semibold">{{ $erep->material->week_number }}</td>
                                <td class="border border-slate-400 py-3 px-4 font-semibold text-[#08244B]">{{ $erep->material->topic }}</td>
                                <td class="border border-slate-400 py-3 px-3 font-bold">{{ $erep->schedule->class_name }}</td>
                                <td class="border border-slate-400 py-3 px-4">
                                    <div class="font-semibold">{{ \Carbon\Carbon::parse($erep->session_date)->locale('id')->translatedFormat('l, d F Y') }}</div>
                                    <div class="text-[11px] text-slate-600">{{ $startT }} - {{ $endT }} WIB</div>
                                </td>
                                <td class="border border-slate-400 py-3 px-3 font-extrabold text-[#08244B]">{{ $roomUjian }}</td>
                                <td class="border border-slate-400 py-3 px-4">
                                    @if($erep->proctors->count() > 0)
                                        <span class="inline-block px-2.5 py-1 rounded bg-amber-100 text-amber-900 font-bold text-[11px]">
                                            {{ $erep->proctors->pluck('name')->join(' & ') }}
                                        </span>
                                    @else
                                        <span class="text-slate-400 italic">Belum diacak</span>
                                    @endif
                                </td>
                                <td class="border border-slate-400 py-2.5 px-3">
                                    <button type="button"
                                            onclick="openEditExamModal({{ $erep->id }}, '{{ $erep->schedule->class_name }}', '{{ $erep->session_date }}', '{{ $startT }}', '{{ $endT }}', '{{ $roomUjian }}')"
                                            class="px-3.5 py-1.5 rounded-lg bg-[#F97316] hover:bg-orange-600 text-white text-[11px] font-bold cursor-pointer">
                                        Edit Waktu ✎
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @endif

    <!-- MODAL-MODAL PENDUKUNG -->
    @if($selectedCourseId && $selectedCourse)
        <!-- Modal Upload RPS -->
        <div id="modalRps" class="hidden fixed inset-0 bg-slate-900/50 z-50 flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6">
                <h3 class="text-base font-extrabold text-[#08244B] mb-4">Unggah File RPS (PDF)</h3>
                <form action="{{ route('koor.rps.upload', $selectedCourse->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
                    @csrf
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Pilih Dokumen RPS (.pdf, maks 10MB)</label>
                        <input type="file" name="rps_file" accept="application/pdf" required
                               class="w-full px-3 py-2 rounded-lg border border-slate-300">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" onclick="document.getElementById('modalRps').classList.add('hidden')"
                                class="px-4 py-2 rounded-lg bg-slate-200 text-slate-700 font-bold cursor-pointer">Batal</button>
                        <button type="submit"
                                class="px-4 py-2 rounded-lg bg-[#08244B] text-white font-bold cursor-pointer">Unggah</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Tambah Materi -->
        <div id="modalTambahMateri" class="hidden fixed inset-0 bg-slate-900/50 z-50 flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6">
                <h3 class="text-base font-extrabold text-[#08244B] mb-4">Tambah Materi & Bahan Ajar</h3>
                <form action="{{ route('koor.rps.material.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3.5 text-xs">
                    @csrf
                    <input type="hidden" name="course_id" value="{{ $selectedCourse->id }}">

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Pekan Ke-</label>
                        <input type="number" name="week_number" min="1" required
                               class="w-full px-3 py-2 rounded-lg border border-slate-300">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Topik / Materi</label>
                        <input type="text" name="topic" required placeholder="Contoh: Array 1 Dimensi atau UTP - Ujian Tengah Praktikum"
                               class="w-full px-3 py-2 rounded-lg border border-slate-300">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">File Bahan Ajar (.pdf - Opsional)</label>
                        <input type="file" name="material_file" accept="application/pdf"
                               class="w-full px-3 py-2 rounded-lg border border-slate-300">
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" onclick="document.getElementById('modalTambahMateri').classList.add('hidden')"
                                class="px-4 py-2 rounded-lg bg-slate-200 text-slate-700 font-bold cursor-pointer">Batal</button>
                        <button type="submit"
                                class="px-4 py-2 rounded-lg bg-[#08244B] text-white font-bold cursor-pointer">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Edit Materi -->
        <div id="modalEditMateri" class="hidden fixed inset-0 bg-slate-900/50 z-50 flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6">
                <h3 class="text-base font-extrabold text-[#08244B] mb-4">Edit Materi & Bahan Ajar</h3>
                <form id="formEditMateri" method="POST" enctype="multipart/form-data" class="space-y-3.5 text-xs">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Pekan Ke-</label>
                        <input type="number" id="edit_week_number" name="week_number" min="1" required
                               class="w-full px-3 py-2 rounded-lg border border-slate-300">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Topik / Materi</label>
                        <input type="text" id="edit_topic" name="topic" required
                               class="w-full px-3 py-2 rounded-lg border border-slate-300">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Ganti File PDF (Biarkan kosong jika tidak diubah)</label>
                        <input type="file" name="material_file" accept="application/pdf"
                               class="w-full px-3 py-2 rounded-lg border border-slate-300">
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" onclick="document.getElementById('modalEditMateri').classList.add('hidden')"
                                class="px-4 py-2 rounded-lg bg-slate-200 text-slate-700 font-bold cursor-pointer">Batal</button>
                        <button type="submit"
                                class="px-4 py-2 rounded-lg bg-[#F97316] text-white font-bold cursor-pointer">Update</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Konfirmasi Hapus Materi -->
        <div id="modalDeleteMateri" class="hidden fixed inset-0 bg-slate-900/50 z-50 flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6">
                <h3 class="text-base font-extrabold text-[#08244B] mb-2">Konfirmasi Hapus Materi</h3>
                <p id="deleteMateriText" class="text-xs text-slate-600 mb-5 leading-relaxed">
                    Apakah Anda yakin ingin menghapus sesi materi ini?
                </p>

                <form id="formDeleteMateri" method="POST" class="flex justify-end gap-2 text-xs">
                    @csrf
                    @method('DELETE')
                    <button type="button" onclick="document.getElementById('modalDeleteMateri').classList.add('hidden')"
                            class="px-4 py-2 rounded-lg bg-slate-200 text-slate-700 font-bold cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white font-bold cursor-pointer">
                        Ya, Hapus
                    </button>
                </form>
            </div>
        </div>

        <!-- Modal Acak Pengawas UTP / UAP -->
        <div id="modalRandomPengawas" class="hidden fixed inset-0 bg-slate-900/50 z-50 flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6">
                <h3 class="text-base font-extrabold text-[#08244B] mb-2">Acak Pengawas & Set Waktu UTP / UAP</h3>
                <p class="text-[11px] text-slate-500 mb-4 leading-relaxed">
                    Pasangan partner asisten tetap dipertahankan (tidak dipisah), pelaksanaan serentak (1 tim tepat 1 kelas), dan ruangan diacak dari <strong>G1.1 s/d G1.6</strong>.
                </p>

                @if($examMaterials->isEmpty())
                    <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-medium mb-4">
                        Belum ada materi dengan keterangan <strong>UTP</strong> atau <strong>UAP</strong>.
                    </div>
                    <div class="flex justify-end">
                        <button type="button" onclick="document.getElementById('modalRandomPengawas').classList.add('hidden')"
                                class="px-4 py-2 rounded-lg bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">Tutup</button>
                    </div>
                @else
                    <form action="{{ route('koor.rps.exam.randomize') }}" method="POST" class="space-y-3.5 text-xs">
                        @csrf
                        <input type="hidden" name="course_id" value="{{ $selectedCourse->id }}">

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Pilih Sesi Ujian (UTP / UAP)</label>
                            <select name="material_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300">
                                @foreach($examMaterials as $mat)
                                    <option value="{{ $mat->id }}">Pekan {{ $mat->week_number }} - {{ $mat->topic }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Tanggal Pelaksanaan Ujian (Serentak)</label>
                            <input type="date" name="session_date" value="{{ date('Y-m-d') }}" required
                                   class="w-full px-3 py-2 rounded-lg border border-slate-300">
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Jam Mulai</label>
                                <input type="time" name="exam_start_time" value="08:00" required
                                       class="w-full px-3 py-2 rounded-lg border border-slate-300">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Jam Selesai</label>
                                <input type="time" name="exam_end_time" value="09:40" required
                                       class="w-full px-3 py-2 rounded-lg border border-slate-300">
                            </div>
                        </div>

                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" onclick="document.getElementById('modalRandomPengawas').classList.add('hidden')"
                                    class="px-4 py-2 rounded-lg bg-slate-200 text-slate-700 font-bold cursor-pointer">Batal</button>
                            <button type="submit"
                                    class="px-4 py-2 rounded-lg bg-[#F97316] text-white font-bold cursor-pointer">Acak & Terapkan</button>
                        </div>
                    </form>
                @endif
            </div>
        </div>

        <!-- Modal Edit Waktu & Ruang UTP / UAP -->
        <div id="modalEditExam" class="hidden fixed inset-0 bg-slate-900/50 z-50 flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6">
                <h3 id="editExamTitle" class="text-base font-extrabold text-[#08244B] mb-4">Edit Waktu & Ruang Ujian</h3>
                <form id="formEditExam" method="POST" class="space-y-3.5 text-xs">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Tanggal Pelaksanaan</label>
                        <input type="date" id="exam_session_date" name="session_date" required
                               class="w-full px-3 py-2 rounded-lg border border-slate-300">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Jam Mulai</label>
                            <input type="time" id="exam_start_time" name="exam_start_time" required
                                   class="w-full px-3 py-2 rounded-lg border border-slate-300">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Jam Selesai</label>
                            <input type="time" id="exam_end_time" name="exam_end_time" required
                                   class="w-full px-3 py-2 rounded-lg border border-slate-300">
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Ruangan (G1.1 - G1.6)</label>
                        <select id="exam_room" name="exam_room" required class="w-full px-3 py-2 rounded-lg border border-slate-300">
                            @foreach(['G1.1', 'G1.2', 'G1.3', 'G1.4', 'G1.5', 'G1.6'] as $rm)
                                <option value="{{ $rm }}">{{ $rm }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" onclick="document.getElementById('modalEditExam').classList.add('hidden')"
                                class="px-4 py-2 rounded-lg bg-slate-200 text-slate-700 font-bold cursor-pointer">Batal</button>
                        <button type="submit"
                                class="px-4 py-2 rounded-lg bg-[#F97316] text-white font-bold cursor-pointer">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>

        <script>
            function openEditMaterialModal(id, weekNumber, topic) {
                document.getElementById('formEditMateri').action = '/koor/rps/material/' + id;
                document.getElementById('edit_week_number').value = weekNumber;
                document.getElementById('edit_topic').value = topic;
                document.getElementById('modalEditMateri').classList.remove('hidden');
            }

            function openDeleteMaterialModal(id, weekNumber, topic) {
                document.getElementById('formDeleteMateri').action = '/koor/rps/material/' + id;
                document.getElementById('deleteMateriText').innerHTML =
                    'Apakah Anda yakin ingin menghapus sesi <strong>Pekan ' + weekNumber + ' (' + topic + ')</strong>? Semua data berita acara pada pekan ini juga akan terhapus.';
                document.getElementById('modalDeleteMateri').classList.remove('hidden');
            }

            function openEditExamModal(reportId, className, dateVal, startVal, endVal, roomVal) {
                document.getElementById('formEditExam').action = '/koor/rps/exam/' + reportId;
                document.getElementById('editExamTitle').innerText = 'Edit Waktu & Ruang Ujian - Kelas ' + className;
                document.getElementById('exam_session_date').value = dateVal;
                document.getElementById('exam_start_time').value = startVal;
                document.getElementById('exam_end_time').value = endVal;
                document.getElementById('exam_room').value = roomVal;
                document.getElementById('modalEditExam').classList.remove('hidden');
            }
        </script>
    @endif

</div>
@endsection