<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Berita Acara Praktikum</title>
    <style>
        body {
            font-family: sans-serif;
            font-size: 11px;
            color: #1e293b;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #08244B;
            padding-bottom: 10px;
            margin-bottom: 16px;
        }
        .header h1 {
            margin: 0;
            font-size: 15px;
            color: #08244B;
            text-transform: uppercase;
        }
        .header p {
            margin: 3px 0 0;
            font-size: 10px;
            color: #475569;
        }
        .meta {
            margin-bottom: 14px;
            font-size: 11px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        th, td {
            border: 1px solid #64748b;
            padding: 6px 8px;
            text-align: center;
        }
        th {
            background-color: #e2e8f0;
            color: #0f172a;
            font-weight: bold;
        }
        td.left {
            text-align: left;
        }
        .saved {
            color: #16a34a;
            font-weight: bold;
        }
        .pending {
            color: #dc2626;
            font-weight: bold;
        }
        .footer {
            margin-top: 24px;
            text-align: right;
            font-size: 10px;
            color: #64748b;
        }
    </style>
</head>
<body>

    <div class="header">
        <h1>REKAPITULASI BERITA ACARA PELAKSANAAN PRAKTIKUM</h1>
        <p>Fakultas Ilmu Komputer - Universitas Brawijaya (Sistem Informasi ASISKU)</p>
    </div>

    <div class="meta">
        <strong>Mata Kuliah:</strong> {{ $course->name }} ({{ $course->code }})<br>
        <strong>Dicetak Oleh:</strong> {{ $generatedBy->name }} ({{ $generatedBy->nim_nip }})<br>
        <strong>Waktu Cetak:</strong> {{ $printedAt }} WIB
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 35px;">Pekan</th>
                <th style="width: 55px;">Kelas</th>
                <th>Materi Praktikum</th>
                <th style="width: 85px;">Tanggal</th>
                <th style="width: 65px;">Hadir</th>
                <th style="width: 65px;">Status</th>
                <th>Asisten Hadir & Catatan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($reports as $rep)
                @php
                    $hadir = $rep->attendances->where('status', 'H')->count();
                    $total = $rep->attendances->count();
                @endphp
                <tr>
                    <td>{{ $rep->material->week_number }}</td>
                    <td>{{ $rep->schedule->class_name }}</td>
                    <td class="left">{{ $rep->material->topic }}</td>
                    <td>{{ \Carbon\Carbon::parse($rep->session_date)->format('d/m/Y') }}</td>
                    <td>{{ $rep->status === 'saved' ? $hadir . '/' . $total : '-' }}</td>
                    <td class="{{ $rep->status === 'saved' ? 'saved' : 'pending' }}">
                        {{ $rep->status === 'saved' ? 'SAVED' : 'BELUM' }}
                    </td>
                    <td class="left">
                        @if($rep->present_asprak)
                            <strong>Asprak:</strong> {{ str_replace("\n", ', ', trim($rep->present_asprak)) }}<br>
                        @endif
                        @if($rep->notes_for_dosen)
                            <strong>Catatan:</strong> {{ $rep->notes_for_dosen }}
                        @endif
                        @if(!$rep->present_asprak && !$rep->notes_for_dosen)
                            -
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">Tidak ada data pelaksanaan praktikum.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Dokumen ini dihasilkan secara otomatis oleh aplikasi ASISKU - FILKOM UB.
    </div>

</body>
</html>