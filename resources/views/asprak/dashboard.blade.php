@extends('layouts.app')

@section('title', 'Dashboard Asisten Praktikum - ASISKU')
@section('header_title', 'Halo, ' . $user->name)

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

    <!-- KOLOM KIRI (4/12): Kartu Profil & Kartu Riwayat -->
    <div class="lg:col-span-4 space-y-6">

        <!-- Kartu Profil -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-7 flex flex-col items-center text-center">
            <div class="w-28 h-36 rounded-2xl bg-[#08244B] text-white flex items-center justify-center text-4xl font-extrabold shadow-sm mb-4">
                {{ strtoupper(substr($user->name, 0, 1)) }}
            </div>
            <h2 class="text-base font-extrabold text-[#08244B]">
                {{ $user->name }}
            </h2>
            <span class="mt-2 inline-block px-4 py-1 rounded-lg bg-slate-200/80 text-slate-700 text-xs font-bold">
                {{ $user->nim_nip }}
            </span>
        </div>

        <!-- Kartu Riwayat -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
            <div class="flex items-center justify-between mb-4">
                <span class="text-sm font-extrabold text-[#08244B]">📋 Riwayat</span>
                @if($missedCount > 0)
                    <span class="text-[10px] font-bold text-red-600 bg-red-50 border border-red-200 px-2.5 py-0.5 rounded-full">
                        {{ $missedCount }} Terlewat
                    </span>
                @endif
            </div>

            <div class="space-y-3 text-xs">
                @forelse($reports as $rep)
                    @php
                        $repDate = \Carbon\Carbon::parse($rep->session_date);
                        $startTime = $rep->exam_start_time ?? $rep->schedule->start_time;
                        $endTime = $rep->exam_end_time ?? $rep->schedule->end_time;
                        $examStartDateTime = \Carbon\Carbon::parse($rep->session_date . ' ' . $startTime, 'Asia/Jakarta');

                        $isLockedExam = $rep->is_exam_session && $now->lt($examStartDateTime);
                        $isMissed = !$isLockedExam && $rep->status === 'pending' && (
                            $repDate->lt(\Carbon\Carbon::today('Asia/Jakarta')) ||
                            ($repDate->isToday() && $currentTime > $endTime)
                        );
                        $roomLabel = ($rep->is_exam_session && $rep->exam_room) ? $rep->exam_room : $rep->schedule->room;
                    @endphp

                    @if($isLockedExam)
                        <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-950">
                            <p class="font-bold">
                                [{{ $examStartDateTime->locale('id')->translatedFormat('l, d F Y') }}]
                            </p>
                            <p class="mt-0.5 text-[11px]">
                                Jadwal Pengawas {{ $rep->material->topic }} ({{ $rep->schedule->class_name }} • {{ $roomLabel }}) pukul {{ substr($startTime, 0, 5) }} WIB
                            </p>
                        </div>
                    @elseif($isMissed)
                        <a href="{{ route('asprak.berita-acara.edit', $rep->id) }}"
                           class="block p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 hover:bg-red-100 transition">
                            <p class="font-bold">
                                [{{ $repDate->locale('id')->translatedFormat('l, d F Y') }}]
                            </p>
                            <p class="mt-0.5 text-[11px]">
                                Berita Acara {{ $rep->schedule->course->name }} ({{ $rep->schedule->class_name }}) belum dibuat
                            </p>
                        </a>
                    @else
                        <a href="{{ route('asprak.berita-acara.edit', $rep->id) }}"
                           class="block text-slate-700 hover:text-[#08244B] transition">
                            <p class="font-bold text-slate-900">
                                [{{ $repDate->locale('id')->translatedFormat('l, d F Y') }}]
                            </p>
                            <p class="mt-0.5 text-[11px]">
                                Berita Acara {{ $rep->schedule->course->name }} ({{ $rep->schedule->class_name }})
                                {{ $rep->status === 'saved' ? 'telah dibuat' : 'siap diisi' }}
                            </p>
                        </a>
                    @endif
                @empty
                    <p class="text-slate-400 text-[11px]">Belum ada riwayat berita acara.</p>
                @endforelse
            </div>
        </div>

    </div>

    <!-- KOLOM KANAN (8/12): Praktikum Terdekat & Jadwal Praktikum -->
    <div class="lg:col-span-8 space-y-6">

        <!-- Kartu Praktikum Terdekat -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
            <div class="flex items-center justify-between mb-4">
                <span class="text-sm font-extrabold text-[#08244B]">🕒 Praktikum Terdekat</span>
                @if($isSessionActive && $activeReport)
                    <a href="{{ route('asprak.berita-acara.edit', $activeReport->id) }}"
                       class="px-3.5 py-1 rounded-lg bg-green-600 hover:bg-green-700 text-white text-[11px] font-bold transition">
                        Isi Berita Acara Sekarang →
                    </a>
                @endif
            </div>

            <!-- Pemberitahuan Pengawas UTP / UAP Jika Sudah Di-Set Koor -->
            @if(isset($upcomingExamReport) && $upcomingExamReport)
                @php
                    $examStartTime = $upcomingExamReport->exam_start_time ?? $upcomingExamReport->schedule->start_time;
                    $examEndTime = $upcomingExamReport->exam_end_time ?? $upcomingExamReport->schedule->end_time;
                    $examStart = \Carbon\Carbon::parse($upcomingExamReport->session_date . ' ' . $examStartTime, 'Asia/Jakarta');
                    $isExamOpen = $now->gte($examStart);
                    $examRoom = $upcomingExamReport->exam_room ?? $upcomingExamReport->schedule->room;
                @endphp

                <div class="mb-4 p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-950 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div>
                        <span class="font-extrabold">📢 Tugas Pengawas {{ $upcomingExamReport->material->topic }}:</span>
                        Kelas <strong>{{ $upcomingExamReport->schedule->class_name }}</strong> ({{ $examRoom }}) •
                        {{ $examStart->locale('id')->translatedFormat('d M Y') }}, {{ substr($examStartTime, 0, 5) }} - {{ substr($examEndTime, 0, 5) }} WIB
                    </div>
                    @if($isExamOpen)
                        <a href="{{ route('asprak.berita-acara.edit', $upcomingExamReport->id) }}"
                           class="px-3.5 py-1 rounded-lg bg-[#F97316] hover:bg-orange-600 text-white text-[11px] font-bold">
                            Isi Berita Acara
                        </a>
                    @else
                        <span class="px-3 py-1 rounded-lg bg-slate-200 text-slate-600 text-[10px] font-bold">
                            Dibuka Pukul {{ substr($examStartTime, 0, 5) }} WIB
                        </span>
                    @endif
                </div>
            @endif

            <div class="overflow-x-auto">
                <table class="w-full border-collapse border border-slate-400 text-xs text-center">
                    <thead>
                        <tr class="bg-slate-300 text-slate-800 font-bold">
                            <th class="border border-slate-400 py-2.5 px-3 w-28">Ruang</th>
                            <th class="border border-slate-400 py-2.5 px-4">Mata Kuliah</th>
                            <th class="border border-slate-400 py-2.5 px-4 w-40">Jam</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if($nearestSchedule)
                            <tr class="{{ $isSessionActive ? 'bg-sky-50 font-bold text-[#08244B]' : 'bg-white text-slate-800' }}">
                                <td class="border border-slate-400 py-3 px-3">{{ $nearestSchedule->room }}</td>
                                <td class="border border-slate-400 py-3 px-4">
                                    {{ $nearestSchedule->course->name }} ({{ $nearestSchedule->class_name }})
                                </td>
                                <td class="border border-slate-400 py-3 px-4">
                                    {{ substr($nearestSchedule->start_time, 0, 5) }} - {{ substr($nearestSchedule->end_time, 0, 5) }}
                                </td>
                            </tr>
                        @else
                            <tr>
                                <td colspan="3" class="border border-slate-400 py-4 text-slate-400">
                                    Belum ada jadwal praktikum terdekat.
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Kartu Jadwal Praktikum -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
            <div class="flex items-center gap-2 mb-4">
                <span class="text-sm font-extrabold text-[#08244B]">📅 Jadwal Praktikum</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse border border-slate-400 text-xs text-center">
                    <thead>
                        <tr class="bg-slate-300 text-slate-800 font-bold">
                            <th class="border border-slate-400 py-2.5 px-3 w-28">Hari</th>
                            <th class="border border-slate-400 py-2.5 px-4">Mata Kuliah</th>
                            <th class="border border-slate-400 py-2.5 px-4 w-40">Jam</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($schedules as $sch)
                            @php
                                $isCurrentRow = ($sch->day === $todayName && $currentTime >= $sch->start_time && $currentTime <= $sch->end_time);
                            @endphp
                            <tr class="{{ $isCurrentRow ? 'bg-sky-100 font-bold text-[#08244B]' : 'bg-white text-slate-800' }}">
                                <td class="border border-slate-400 py-3 px-3">{{ $sch->day }}</td>
                                <td class="border border-slate-400 py-3 px-4">{{ $sch->course->name }} ({{ $sch->class_name }})</td>
                                <td class="border border-slate-400 py-3 px-4">{{ substr($sch->start_time, 0, 5) }} - {{ substr($sch->end_time, 0, 5) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="border border-slate-400 py-4 text-slate-400">
                                    Tidak ada jadwal terdaftar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</div>
@endsection