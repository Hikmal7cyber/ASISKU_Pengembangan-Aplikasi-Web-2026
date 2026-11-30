@extends('layouts.app')

@section('title', 'Dashboard Asisten Praktikum - ASISKU')
@section('header_title', 'DASHBOARD')

@section('content')
<div class="space-y-6">

    <!-- Banner Sambutan -->
    <div class="bg-[#08244B] rounded-2xl px-8 py-6 text-white shadow-md">
        <h2 class="text-xl md:text-2xl font-extrabold tracking-tight">
            Selamat Datang, {{ $user->name }}!
        </h2>
        <p class="text-xs md:text-sm text-slate-200 mt-1">
            {{ $user->nim_nip }} • Asisten Praktikum
        </p>
    </div>

    <!-- Grid Utama 2 Kolom -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">

        <!-- Kolom Kiri: Praktikum Terdekat & Jadwal Praktikum -->
        <div class="space-y-6">

            <!-- Kartu Praktikum Terdekat -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
                <div class="flex items-center gap-2 mb-4">
                    <span class="text-base font-extrabold text-[#08244B]">🕒 Praktikum Terdekat</span>
                </div>

                <!-- Notifikasi Jadwal Pengawasan UTP / UAP yang Di-Set Co. Asprak -->
                @if(isset($upcomingExamReport) &&$upcomingExamReport)
                    @php
                        $examStartTime = $upcomingExamReport->exam_start_time ?? $upcomingExamReport->schedule->start_time;
                        $examEndTime = $upcomingExamReport->exam_end_time ?? $upcomingExamReport->schedule->end_time;
                        $examStart = \Carbon\Carbon::parse($upcomingExamReport->session_date . ' ' .$examStartTime, 'Asia/Jakarta');
                        $isExamOpen =$now->gte($examStart);$examRoom = $upcomingExamReport->exam_room ?? $upcomingExamReport->schedule->room;
                    @endphp

                    @if($isExamOpen)
                        <a href="{{ route('asprak.berita-acara.edit', $upcomingExamReport->id) }}"
                           class="mb-3 block bg-amber-50 hover:bg-amber-100 border border-amber-300 transition rounded-xl px-5 py-3.5 text-amber-950 shadow-sm">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-extrabold">
                                    📢 Pengawas {{ $upcomingExamReport->material->topic }} ({{$upcomingExamReport->schedule->class_name }})
                                </span>
                                <span class="bg-[#F97316] text-white text-[11px] font-extrabold px-3 py-0.5 rounded-lg">
                                    {{ $examRoom }}
                                </span>
                            </div>
                            <p class="text-[11px] mt-1 font-medium text-amber-900">
                                {{ $examStart->locale('id')->translatedFormat('l, d F Y') }} • {{ substr($examStartTime, 0, 5) }} - {{ substr($examEndTime, 0, 5) }} WIB
                            </p>
                            <p class="text-[11px] mt-1 font-bold text-green-700">
                                Sesi ujian telah dimulai — Klik untuk mengisi Berita Acara →
                            </p>
                        </a>
                    @else
                        <div class="mb-3 bg-amber-50/80 border border-amber-200 rounded-xl px-5 py-3.5 text-amber-950">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-extrabold">
                                    📢 Jadwal Pengawas {{ $upcomingExamReport->material->topic }} ({{$upcomingExamReport->schedule->class_name }})
                                </span>
                                <span class="bg-amber-200 text-amber-950 text-[11px] font-extrabold px-3 py-0.5 rounded-lg">
                                    {{ $examRoom }}
                                </span>
                            </div>
                            <p class="text-[11px] mt-1 font-medium text-amber-900">
                                {{ $examStart->locale('id')->translatedFormat('l, d F Y') }} • {{ substr($examStartTime, 0, 5) }} - {{ substr($examEndTime, 0, 5) }} WIB
                            </p>
                            <p class="text-[11px] mt-1 font-semibold text-slate-500 italic">
                                🔒 Berita acara baru dapat dibuka saat jam ujian dimulai
                            </p>
                        </div>
                    @endif
                @endif

                <!-- Jadwal Praktikum Reguler Terdekat -->
                @if($nearestSchedule)
                    @if($isSessionActive &&$activeReport)
                        <a href="{{ route('asprak.berita-acara.edit', $activeReport->id) }}"
                           class="block bg-[#08244B] hover:bg-[#0d3366] transition rounded-xl px-5 py-3.5 text-white flex items-center justify-between shadow">
                            <div>
                                <p class="text-xs font-bold">{{ $nearestSchedule->course->name }} ({{$nearestSchedule->class_name }})</p>
                                <p class="text-[11px] text-orange-300 font-semibold mt-0.5">
                                    Sedang Berlangsung • Klik untuk isi Berita Acara
                                </p>
                            </div>
                            <span class="bg-white text-[#08244B] text-xs font-extrabold px-3.5 py-1.5 rounded-lg">
                                {{ $nearestSchedule->room }}
                            </span>
                        </a>
                    @else
                        <div class="bg-[#08244B] rounded-xl px-5 py-3.5 text-white flex items-center justify-between">
                            <div>
                                <p class="text-xs font-bold">{{ $nearestSchedule->course->name }} ({{$nearestSchedule->class_name }})</p>
                                <p class="text-[11px] text-slate-300 mt-0.5">
                                    {{ $nearestSchedule->day }}, {{ substr($nearestSchedule->start_time, 0, 5) }} - {{ substr($nearestSchedule->end_time, 0, 5) }} WIB
                                </p>
                            </div>
                            <span class="bg-white text-[#08244B] text-xs font-extrabold px-3.5 py-1.5 rounded-lg">
                                {{ $nearestSchedule->room }}
                            </span>
                        </div>
                    @endif
                @else
                    <p class="text-xs text-slate-400">Belum ada jadwal praktikum.</p>
                @endif
            </div>

            <!-- Kartu Jadwal Praktikum -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
                <div class="flex items-center gap-2 mb-4">
                    <span class="text-base font-extrabold text-[#08244B]">📅 Jadwal Praktikum</span>
                </div>

                <div class="space-y-2.5">
                    @forelse($schedules as$sch)
                        <div class="bg-[#08244B] rounded-xl px-5 py-3 text-white flex items-center justify-between">
                            <div>
                                <p class="text-xs font-bold">{{ $sch->course->name }} ({{$sch->class_name }})</p>
                                <p class="text-[11px] text-slate-300">
                                    {{ $sch->day }}, {{ substr($sch->start_time, 0, 5) }} - {{ substr($sch->end_time, 0, 5) }}
                                </p>
                            </div>
                            <span class="bg-white text-[#08244B] text-xs font-extrabold px-3.5 py-1 rounded-lg">
                                {{ $sch->room }}
                            </span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">Tidak ada jadwal terdaftar.</p>
                    @endforelse
                </div>
            </div>

        </div>

        <!-- Kolom Kanan: Riwayat & Pemberitahuan -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
            <div class="flex items-center justify-between mb-4">
                <span class="text-base font-extrabold text-[#08244B]">📄 Riwayat</span>
                @if($missedCount > 0)
                    <span class="text-[11px] font-bold text-red-600 bg-red-50 border border-red-200 px-3 py-1 rounded-full">
                        {{ $missedCount }} Belum Diisi
                    </span>
                @endif
            </div>

            <div class="space-y-3">
                @forelse($reports as$rep)
                    @php
                        $repDate = \Carbon\Carbon::parse($rep->session_date);$startTime = $rep->exam_start_time ?? $rep->schedule->start_time;
                        $endTime = $rep->exam_end_time ?? $rep->schedule->end_time;
                        $examStartDateTime = \Carbon\Carbon::parse($rep->session_date . ' ' .$startTime, 'Asia/Jakarta');

                        $isLockedExam =$rep->is_exam_session && $now->lt($examStartDateTime);
                        $isMissed = !$isLockedExam && $rep->status === 'pending' && ($repDate->lt(\Carbon\Carbon::today('Asia/Jakarta')) ||
                            ($repDate->isToday() && $currentTime >$endTime)
                        );
                        $roomLabel = ($rep->is_exam_session &&$rep->exam_room) ? $rep->exam_room :$rep->schedule->room;
                    @endphp

                    @if($isLockedExam)
                        <div class="block rounded-xl px-5 py-3.5 border bg-amber-50/70 border-amber-200 text-amber-950">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs font-bold">
                                    {{ $rep->schedule->course->name }} ({{ $rep->schedule->class_name }}) • Ruang {{ $roomLabel }}
                                </p>
                                <span class="text-[10px] font-bold px-2.5 py-0.5 rounded bg-slate-200 text-slate-600">
                                    🔒 Terjadwal
                                </span>
                            </div>
                            <p class="text-[11px] font-semibold mt-0.5">
                                Pekan {{ $rep->material->week_number }} - {{$rep->material->topic }}
                            </p>
                            <p class="text-[10px] text-slate-600 mt-1">
                                {{ $examStartDateTime->locale('id')->translatedFormat('l, d F Y • H:i') }} WIB (Dibuka saat jam ujian)
                            </p>
                        </div>
                    @else
                        <a href="{{ route('asprak.berita-acara.edit', $rep->id) }}"
                           class="block rounded-xl px-5 py-3.5 transition border {{ $isMissed ? 'bg-red-50 border-red