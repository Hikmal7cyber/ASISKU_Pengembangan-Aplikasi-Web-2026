@extends('layouts.app')

@section('title', 'Detail Berita Acara - ASISKU')
@section('header_title', 'MONITORING > Berita Acara')

@section('content')
<div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-7">

    @if(session('success'))
        <div class="mb-5 p-3.5 rounded-xl bg-green-50 border border-green-200 text-green-700 text-xs font-semibold">
            {{ session('success') }}
        </div>
    @endif

    <!-- Banner Pekan & Tombol Kembali -->
    <div class="bg-[#08244B] rounded-2xl px-7 py-4 mb-7 flex flex-wrap items-center justify-between gap-4 text-white shadow">
        <h2 class="text-sm md:text-base font-extrabold">
            Pekan {{ $report->material->week_number }}: {{ $report->material->topic }} ({{ $report->schedule->class_name }})
        </h2>

        <a href="{{ auth()->user()->role === 'dosen' ? route('dosen.monitoring', ['course_id' => $report->schedule->course_id]) : route('koor.monitoring', ['course_id' => $report->schedule->course_id]) }}"
           class="px-7 py-2 rounded-xl bg-white hover:bg-slate-100 text-[#08244B] text-xs font-extrabold shadow transition">
            Kembali
        </a>
    </div>

    <!-- Judul Dokumen -->
    <h3 class="text-center text-base md:text-lg font-extrabold text-[#08244B] tracking-wide uppercase mb-6">
        BERITA ACARA PELAKSANAAN<br>PRAKTIKUM
    </h3>

    <!-- Informasi Asprak Hadir & Tanggal -->
    <div class="mb-6 text-xs space-y-1 text-slate-800 font-semibold">
        @if($report->present_asprak)
            @foreach(explode("\n", $report->present_asprak) as $index => $line)
                @if(trim($line) !== '')
                    <p>Asisten Praktikum {{ $index + 1 }}: <span class="font-normal">{{ trim($line) }}</span></p>
                @endif
            @endforeach
        @else
            <p class="text-slate-400 italic">Tidak ada daftar asisten praktikum yang dicatat.</p>
        @endif

        <p class="pt-2 font-bold text-slate-800">
            Date: <span class="font-semibold">{{ \Carbon\Carbon::parse($report->session_date)->locale('id')->translatedFormat('l, d F Y') }}</span>
        </p>
    </div>

    <!-- Tabel Presensi Mahasiswa (Read-Only) -->
    <div class="overflow-x-auto mb-7">
        <table class="w-full border-collapse border border-slate-400 text-xs text-center">
            <thead>
                <tr class="bg-slate-300 text-slate-800 font-bold">
                    <th class="border border-slate-400 py-2.5 px-2 w-12">No</th>
                    <th class="border border-slate-400 py-2.5 px-4">Nama Mahasiswa</th>
                    <th class="border border-slate-400 py-2.5 px-3">NIM</th>
                    <th class="border border-slate-400 py-2.5 px-3 w-24">Kelas</th>
                    <th class="border border-slate-400 py-2.5 px-3 w-24">Status</th>
                    <th class="border border-slate-400 py-2.5 px-3 w-16">%</th>
                </tr>
            </thead>
            <tbody>
                @foreach($report->attendances as $idx => $att)
                    @php
                        $pct = $percentages[$att->student_id] ?? 100;
                        $statusLabel = match($att->status) {
                            'H' => 'Hadir',
                            'S' => 'Sakit',
                            'I' => 'Izin',
                            'A' => 'Alfa',
                            default => '-',
                        };
                    @endphp
                    <tr class="bg-white">
                        <td class="border border-slate-400 py-2.5 px-2">{{ $idx + 1 }}</td>
                        <td class="border border-slate-400 py-2.5 px-4 text-left font-medium">{{ $att->student->name }}</td>
                        <td class="border border-slate-400 py-2.5 px-3">{{ $att->student->nim }}</td>
                        <td class="border border-slate-400 py-2.5 px-3">{{ $att->student->class_name }}</td>
                        <td class="border border-slate-400 py-2.5 px-3 font-bold">{{ $statusLabel }}</td>
                        <td class="border border-slate-400 py-2.5 px-3 font-extrabold {{ $pct >= 80 ? 'text-green-600' : 'text-red-600' }}">
                            {{ $pct }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- Catatan Asprak, Kendala, dan Feedback Dosen -->
    <div class="space-y-4 text-xs">
        <div>
            <p class="font-extrabold text-[#08244B] mb-1">Catatan untuk Dosen:</p>
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-slate-800">
                {{ $report->notes_for_dosen ?: 'Tidak ada catatan.' }}
            </div>
        </div>

        <div>
            <p class="font-extrabold text-[#08244B] mb-1">Kendala Praktikum:</p>
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-slate-800">
                {{ $report->issues ?: 'Tidak ada kendala.' }}
            </div>
        </div>

        <!-- Form Feedback Khusus Dosen -->
        @if(auth()->user()->role === 'dosen')
            <form action="{{ route('dosen.monitoring.feedback', $report->id) }}" method="POST"
                  class="pt-3 border-t border-slate-200">
                @csrf
                <label for="dosen_feedback" class="block font-extrabold text-[#08244B] mb-1.5">
                    Berikan Feedback / Balasan untuk Asisten Praktikum:
                </label>
                <textarea id="dosen_feedback" name="dosen_feedback" rows="3" required
                          placeholder="Tuliskan tanggapan atau arahan untuk asisten praktikum..."
                          class="w-full px-4 py-3 rounded-xl border border-slate-300 text-slate-800 focus:outline-none focus:border-[#08244B]">{{ old('dosen_feedback', $report->dosen_feedback) }}</textarea>
                <div class="mt-2.5 flex justify-end">
                    <button type="submit"
                            class="px-6 py-2 rounded-xl bg-[#08244B] hover:bg-[#0d3366] text-white text-xs font-bold shadow transition cursor-pointer">
                        Kirim Feedback
                    </button>
                </div>
            </form>
        @elseif($report->dosen_feedback)
            <div class="pt-3 border-t border-slate-200">
                <p class="font-extrabold text-[#08244B] mb-1">Feedback dari Dosen:</p>
                <div class="p-4 rounded-xl bg-sky-50 border border-sky-200 text-[#08244B] font-medium">
                    {{ $report->dosen_feedback }}
                </div>
            </div>
        @endif
    </div>

</div>
@endsection