<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap PKL — {{ $internship->student->name }}</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #1e293b; }
        .header { border-bottom: 3px solid #0d9488; padding-bottom: 8px; margin-bottom: 14px; }
        .header h1 { margin: 0; font-size: 16px; color: #134e4a; }
        .header p { margin: 2px 0 0; color: #64748b; }
        h2 { font-size: 12px; color: #0f766e; margin: 16px 0 6px; border-bottom: 1px solid #ccfbf1; padding-bottom: 3px; }
        table { width: 100%; border-collapse: collapse; }
        .info td { padding: 2px 0; vertical-align: top; }
        .info td.label { width: 22%; color: #64748b; }
        .grid th { background: #f0fdfa; color: #0f766e; text-align: left; padding: 5px; font-size: 9px; }
        .grid td { padding: 4px 5px; border-bottom: 1px solid #f1f5f9; }
        .bar { background: #f1f5f9; height: 7px; width: 100%; }
        .bar span { display: block; height: 7px; background: #14b8a6; }
        .stat { display: inline-block; width: 15%; margin-right: 1%; text-align: center; background: #f8fafc; padding: 6px 0; }
        .stat strong { display: block; font-size: 14px; }
        .score { font-size: 22px; font-weight: bold; color: #0f766e; }
        .footer { margin-top: 20px; color: #94a3b8; font-size: 8px; text-align: right; }
        .right { text-align: right; }
    </style>
</head>
<body>
    @php $profile = $internship->student->studentProfile; @endphp

    <div class="header">
        <h1>Rekap Praktik Kerja Lapangan</h1>
        <p>{{ $schoolName }} · Dicetak {{ $generatedAt->translatedFormat('d F Y H:i') }}</p>
    </div>

    <table class="info">
        <tr><td class="label">Nama</td><td><strong>{{ $internship->student->name }}</strong></td><td class="label">Perusahaan</td><td>{{ $internship->company->name }}</td></tr>
        <tr><td class="label">NIS / Kelas</td><td>{{ $profile->nis }} / {{ $profile->class_name }}</td><td class="label">Mentor</td><td>{{ $internship->mentor->name }}</td></tr>
        <tr><td class="label">Jurusan</td><td>{{ $profile->department->name }}</td><td class="label">Guru Pembimbing</td><td>{{ $internship->teacher->name }}</td></tr>
        <tr><td class="label">Periode</td><td colspan="3">{{ $internship->start_date->translatedFormat('d F Y') }} – {{ $internship->end_date->translatedFormat('d F Y') }}</td></tr>
    </table>

    <h2>Skor Kesehatan PKL</h2>
    <table>
        <tr>
            <td style="width:20%"><span class="score">{{ $health->score }}</span>/100<br>{{ $health->label() }}</td>
            <td>
                <table class="grid">
                    @foreach (\App\Data\HealthScore::componentLabels() as $key => $label)
                        <tr>
                            <td style="width:30%">{{ $label }}</td>
                            <td><div class="bar"><span style="width: {{ round($health->components[$key] * 100) }}%"></span></div></td>
                            <td class="right" style="width:10%">{{ round($health->components[$key] * 100) }}%</td>
                        </tr>
                    @endforeach
                </table>
            </td>
        </tr>
    </table>

    <h2>Rekap Presensi</h2>
    @foreach ($attendance as $label => $count)
        <div class="stat"><strong>{{ $count }}</strong>{{ $label }}</div>
    @endforeach

    <h2>Ketercapaian Capaian Pembelajaran</h2>
    <table class="grid">
        <thead><tr><th>Kode</th><th>Capaian Pembelajaran</th><th class="right">Jam</th><th style="width:25%">Progres</th></tr></thead>
        <tbody>
            @foreach ($progress as $row)
                <tr>
                    <td><strong>{{ $row->code }}</strong></td>
                    <td>{{ $row->title }}</td>
                    <td class="right">{{ $row->achieved_hours }} / {{ $row->target_hours }}</td>
                    <td><div class="bar"><span style="width: {{ $row->percentage }}%"></span></div> {{ $row->percentage }}%</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($summary)
        <h2>Penilaian Akhir</h2>
        <p>Rata-rata nilai CP <strong>{{ $summary['competency_average'] }}</strong> · Nilai sikap <strong>{{ $summary['attitude'] }}</strong> ·
            Nilai akhir <strong>{{ $summary['final'] }} ({{ $summary['predicate'] }})</strong></p>
        @if ($internship->final_notes)
            <p><em>“{{ $internship->final_notes }}”</em></p>
        @endif
    @endif

    <h2>Jurnal Tervalidasi ({{ $journals->count() }} jurnal, {{ $journals->sum('duration_hours') }} jam)</h2>
    <table class="grid">
        <thead><tr><th style="width:14%">Tanggal</th><th>Kegiatan</th><th style="width:22%">CP</th><th class="right" style="width:8%">Jam</th></tr></thead>
        <tbody>
            @foreach ($journals as $journal)
                <tr>
                    <td>{{ $journal->date->translatedFormat('d M Y') }}</td>
                    <td>{{ $journal->title }}</td>
                    <td>{{ $journal->competencies->pluck('code')->implode(', ') }}</td>
                    <td class="right">{{ $journal->duration_hours }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p class="footer">Dokumen ini dihasilkan otomatis oleh Vokatia — Sistem Monitoring PKL & Pemetaan Kompetensi.</p>
</body>
</html>
