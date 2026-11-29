<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Sertifikat PKL — {{ $internship->student->name }}</title>
    <style>
        @page { margin: 0; }
        body { font-family: 'DejaVu Sans', sans-serif; color: #1e293b; margin: 0; }
        .page { position: relative; padding: 40px 56px; height: 100%; border: 14px solid #0d9488; box-sizing: border-box; }
        .inner { border: 1px solid #99f6e4; padding: 28px 36px; height: 100%; box-sizing: border-box; }
        .school { text-align: center; font-size: 13px; letter-spacing: 3px; color: #0f766e; text-transform: uppercase; }
        h1 { text-align: center; font-size: 34px; margin: 10px 0 2px; color: #134e4a; letter-spacing: 1px; }
        .subtitle { text-align: center; font-size: 12px; color: #64748b; }
        .name { text-align: center; font-size: 28px; font-weight: bold; margin: 22px 0 4px; color: #0f172a; }
        .desc { text-align: center; font-size: 12px; line-height: 1.6; color: #334155; margin: 0 60px; }
        table.cp { width: 100%; border-collapse: collapse; margin-top: 18px; font-size: 10px; }
        table.cp th { background: #f0fdfa; color: #0f766e; text-align: left; padding: 5px 8px; border-bottom: 1px solid #99f6e4; }
        table.cp td { padding: 4px 8px; border-bottom: 1px solid #f1f5f9; }
        .footer { width: 100%; margin-top: 18px; }
        .footer td { vertical-align: bottom; font-size: 11px; }
        .badge { display: inline-block; background: #0d9488; color: #fff; padding: 6px 14px; border-radius: 6px; font-weight: bold; font-size: 14px; }
        .qr { width: 92px; height: 92px; }
        .muted { color: #64748b; font-size: 9px; }
    </style>
</head>
<body>
<div class="page">
    <div class="inner">
        <p class="school">{{ $schoolName }}</p>
        <h1>SERTIFIKAT KOMPETENSI PKL</h1>
        <p class="subtitle">Praktik Kerja Lapangan Berbasis Pemetaan Capaian Pembelajaran</p>

        <p class="name">{{ $internship->student->name }}</p>
        <p class="desc">
            NIS {{ $internship->student->studentProfile->nis }} · {{ $internship->student->studentProfile->department->name }}<br>
            telah menyelesaikan Praktik Kerja Lapangan di <strong>{{ $internship->company->name }}</strong>
            pada {{ $internship->start_date->translatedFormat('d F Y') }} – {{ $internship->end_date->translatedFormat('d F Y') }}
            dengan predikat <strong>{{ $summary['predicate'] }}</strong>.
        </p>

        <table class="cp">
            <thead><tr><th>Kode</th><th>Capaian Pembelajaran</th><th style="text-align:right">Jam Tervalidasi</th><th style="text-align:right">Nilai</th></tr></thead>
            <tbody>
                @php $scores = $internship->assessments->keyBy('competency_id'); @endphp
                @foreach ($progress as $row)
                    <tr>
                        <td><strong>{{ $row->code }}</strong></td>
                        <td>{{ $row->title }}</td>
                        <td style="text-align:right">{{ $row->achieved_hours }} / {{ $row->target_hours }}</td>
                        <td style="text-align:right"><strong>{{ $scores->get($row->id)?->score ?? '-' }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table class="footer">
            <tr>
                <td style="width:30%">
                    <img src="{{ $qrCode }}" class="qr" alt="QR verifikasi"><br>
                    <span class="muted">Pindai untuk verifikasi keaslian<br>{{ $verificationUrl }}</span>
                </td>
                <td style="width:30%; text-align:center">
                    <span class="badge">Nilai Akhir {{ $summary['final'] }}</span><br>
                    <span class="muted">Rata-rata CP {{ $summary['competency_average'] }} · Sikap {{ $summary['attitude'] }}</span>
                </td>
                <td style="width:40%; text-align:right">
                    Cianjur, {{ $internship->assessed_at->translatedFormat('d F Y') }}<br>Mentor Industri<br><br><br>
                    <strong>{{ $internship->mentor->name }}</strong><br>
                    <span class="muted">{{ $internship->company->name }}</span>
                </td>
            </tr>
        </table>
    </div>
</div>
</body>
</html>
