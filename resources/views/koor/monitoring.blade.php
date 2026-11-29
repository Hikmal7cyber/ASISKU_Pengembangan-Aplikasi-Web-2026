@extends('layouts.app')

@section('title', 'Monitoring Praktikum - ASISKU')
@section('header_title', 'MONITORING')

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

    <!-- Dropdown Sortir Mata Kuliah & Tombol Acak Pengawas UTP/UAP -->
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <form method="GET" action="{{ route('koor.monitoring') }}" class="w-full max-w-xs">
            <select name="course_id" onchange="this.form.submit()"
                    class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 bg-white focus:outline-none focus:border-[#08244B]">
                <option value="">Mata Kuliah</option>
                @foreach($courses as $course)
                    <option value="{{ $course->id }}" {{ $selectedCourseId == $course->id ? 'selected' : '' }}>
                        {{ $course->name }}
                    </option>
                @endforeach
            </select>
        </form>

        @if($selectedCourseId && $selectedCourse)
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
    @else
        <!-- Banner Monitoring & Tombol Unduh Rekap PDF -->
        <div class="bg-[#08244B] rounded-2xl px-7 py-4 mb-6 flex flex-wrap items-center justify-between gap-4 text-white shadow">
            <h2 class="text-sm md:text-base font-extrabold">
                Monitoring Pelaksanaan - {{ $selectedCourse->name }}
            </h2>

            <a href="{{ route('koor.monitoring.pdf', ['course_id' => $selectedCourse->id]) }}"
               class="px-7 py-2 rounded-xl bg-white hover:bg-slate-100 text-[#08244B] text-xs font-extrabold shadow transition">
                Unduh
            </a>
        </div>

        <!-- Tabel Monitoring -->
        <div class="overflow-x-auto">
            <table class="w-full border-collapse border border-slate-400 text-xs text-center">
                <thead>
                    <tr class="bg-slate-300 text-slate-800 font-bold">
                        <th class="border border-slate-400 py-3 px-3 w-16">Pekan</th>
                        <th class="border border-slate-400 py-3 px-4">Mata Kuliah</th>
                        <th class="border border-slate-400 py-3 px-4">Materi & Pengawas</th>
                        <th class="border border-slate-400 py-3 px-3 w-28">Kelas / Ruang</th>
                        <th class="border border-slate-400 py-3 px-4 w-36">Berita Acara</th>
                        <th class="border border-slate-400 py-3 px-4 w-32">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($reports as $rep)
                        @php
                            $repDate = \Carbon\Carbon::parse($rep->session_date);
                            $isMissed = $rep->status === 'pending' && (
                                $repDate->lt(\Carbon\Carbon::today('Asia/Jakarta')) ||
                                ($repDate->isToday() && $currentTime > $rep->schedule->end_time)
                            );
                            $activeRoom = ($rep->is_exam_session && $rep->exam_room) ? $rep->exam_room : $rep->schedule->room;
                        @endphp
                        <tr class="{{ $isMissed ? 'bg-red-50 text-red-800 font-semibold' : 'bg-white text-slate-800' }}">
                            <td class="border border-slate-400 py-3 px-3 font-semibold">{{ $rep->material->week_number }}</td>
                            <td class="border border-slate-400 py-3 px-4">{{ $selectedCourse->name }}</td>
                            <td class="border border-slate-400 py-3 px-4">
                                <div>{{ $rep->material->topic }}</div>
                                @if($rep->is_exam_session && $rep->proctors->count() > 0)
                                    <div class="mt-1 inline-block px-2.5 py-0.5 rounded bg-amber-100 text-amber-900 text-[10px] font-bold">
                                        Pengawas Ujian: {{ $rep->proctors->pluck('name')->join(' & ') }}
                                    </div>
                                @endif
                            </td>
                            <td class="border border-slate-400 py-3 px-3">
                                <div>{{ $rep->schedule->class_name }}</div>
                                <span class="text-[10px] font-bold {{ $rep->is_exam_session ? 'text-[#08244B]' : 'text-slate-500' }}">
                                    ({{ $activeRoom }})
                                </span>
                            </td>
                            <td class="border border-slate-400 py-3 px-4 font-bold">
                                @if($rep->status === 'saved')
                                    <span class="text-green-600">SAVED</span>
                                    @if(!$rep->is_read_by_dosen && $rep->notes_for_dosen)
                                        <span class="ml-1 inline-block w-2 h-2 rounded-full bg-red-400" title="Catatan baru belum dibaca"></span>
                                    @endif
                                @else
                                    <span class="{{ $isMissed ? 'text-red-700' : 'text-slate-600' }}">Belum Dibuat</span>
                                @endif
                            </td>
                            <td class="border border-slate-400 py-2.5 px-3">
                                @if($rep->status === 'saved')
                                    <a href="{{ route('koor.monitoring.show', $rep->id) }}"
                                       class="inline-flex items-center justify-center px-5 py-1.5 rounded-lg bg-[#08244B] hover:bg-[#0d3366] text-white text-[11px] font-bold shadow-sm transition">
                                        Lihat
                                    </a>
                                @else
                                    <span class="text-[11px] opacity-60">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="border border-slate-400 py-6 text-slate-400">
                                Belum ada data monitoring untuk mata kuliah ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- MODAL ACAK PENGAWAS UTP / UAP -->
        <div id="modalRandomPengawas" class="hidden fixed inset-0 bg-slate-900/50 z-50 flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6">
                <h3 class="text-base font-extrabold text-[#08244B] mb-2">Acak Pengawas UTP / UAP</h3>
                <p class="text-[11px] text-slate-500 mb-4 leading-relaxed">
                    Pasangan partner asisten tetap dipertahankan (tidak dipisah), pelaksanaan ujian serentak (1 tim tepat 1 kelas), dan ruangan praktikum akan diacak otomatis dari <strong>G1.1 s/d G1.6</strong>.
                </p>

                @if($examMaterials->isEmpty())
                    <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-medium mb-4">
                        Belum ada materi pekanan yang memiliki keterangan <strong>UTP</strong> atau <strong>UAP</strong> pada mata kuliah ini. Tambahkan terlebih dahulu di menu <strong>RPS & BAHAN AJAR</strong>.
                    </div>
                    <div class="flex justify-end">
                        <button type="button" onclick="document.getElementById('modalRandomPengawas').classList.add('hidden')"
                                class="px-4 py-2 rounded-lg bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">Tutup</button>
                    </div>
                @else
                    <form action="{{ route('koor.monitoring.randomize') }}" method="POST" class="space-y-4 text-xs">
                        @csrf
                        <input type="hidden" name="course_id" value="{{ $selectedCourse->id }}">

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Pilih Pekan / Sesi Ujian (UTP / UAP)</label>
                            <select name="material_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300">
                                @foreach($examMaterials as $mat)
                                    <option value="{{ $mat->id }}">Pekan {{ $mat->week_number }} - {{ $mat->topic }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" onclick="document.getElementById('modalRandomPengawas').classList.add('hidden')"
                                    class="px-4 py-2 rounded-lg bg-slate-200 text-slate-700 font-bold cursor-pointer">Batal</button>
                            <button type="submit"
                                    class="px-4 py-2 rounded-lg bg-[#F97316] text-white font-bold cursor-pointer">Acak Sekarang</button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    @endif

</div>
@endsection