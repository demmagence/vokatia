<x-layouts.dashboard :title="'Detail Siswa — '.$internship->student->name">
    @php $profile = $internship->student->studentProfile; @endphp

    {{-- Header identitas --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-4">
            <x-avatar :user="$internship->student" size="size-14" class="text-base" />
            <div>
                <h1 class="page-title">{{ $internship->student->name }}</h1>
                <p class="muted">{{ $profile->nis }} · {{ $profile->class_name }} · {{ $profile->department->code }} — {{ $internship->company->name }}</p>
                <p class="text-xs text-slate-400">
                    Periode {{ $internship->start_date->translatedFormat('d M Y') }} – {{ $internship->end_date->translatedFormat('d M Y') }}
                    · Guru: {{ $internship->teacher->name }} · Mentor: {{ $internship->mentor->name }}
                </p>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('reports.student', $internship) }}" class="btn btn-secondary btn-sm"><x-heroicon-o-arrow-down-tray class="size-4" /> Rekap PDF</a>
            @can('assess', $internship)
                <a href="{{ route('mentor.assessments.edit', $internship) }}" class="btn btn-primary btn-sm"><x-heroicon-o-star class="size-4" /> {{ $summary ? 'Ubah penilaian' : 'Beri penilaian akhir' }}</a>
            @endcan
            @can('downloadCertificate', $internship)
                <a href="{{ route('certificates.download', $internship) }}" class="btn btn-secondary btn-sm"><x-heroicon-o-trophy class="size-4" /> Sertifikat</a>
            @endcan
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        {{-- Skor Kesehatan --}}
        <section class="card p-5">
            <div class="flex items-center justify-between">
                <h2 class="card-title">Skor Kesehatan PKL</h2>
                <x-status-badge :status="$health" />
            </div>
            <div class="mt-4 flex items-center gap-5">
                <x-health-ring :health="$health" :size="104" />
                <dl class="flex-1 space-y-2">
                    @foreach (\App\Data\HealthScore::componentLabels() as $key => $label)
                        <div>
                            <div class="flex justify-between text-xs"><dt class="text-slate-500">{{ $label }}</dt><dd class="font-medium tabular-nums">{{ round($health->components[$key] * 100) }}%</dd></div>
                            <x-progress-bar :value="$health->components[$key] * 100" :label="$label" class="mt-1" />
                        </div>
                    @endforeach
                </dl>
            </div>
            @if ($summary)
                <div class="mt-5 rounded-xl bg-brand-50 p-3 text-sm text-brand-800">
                    Nilai akhir <strong>{{ $summary['final'] }}</strong> ({{ $summary['predicate'] }}) — rata-rata CP {{ $summary['competency_average'] }}, sikap {{ $summary['attitude'] }}.
                </div>
            @endif
        </section>

        {{-- Radar --}}
        <section class="card p-5 lg:col-span-2">
            <h2 class="card-title">Radar Kesenjangan Kompetensi</h2>
            <p class="text-xs text-slate-500">Target proporsional {{ round($internship->elapsedRatio() * 100) }}% (berdasarkan waktu PKL berjalan) vs capaian jam tervalidasi.</p>
            <div class="mt-3 grid gap-4 md:grid-cols-5">
                <x-radar-chart :data="$radar" height="h-72" class="md:col-span-3" />
                <div class="md:col-span-2">
                    <h3 class="flex items-center gap-1.5 text-xs font-semibold tracking-wide text-slate-500 uppercase"><x-heroicon-o-light-bulb class="size-4 text-amber-500" /> Rekomendasi Fokus</h3>
                    <ul class="mt-2 space-y-2">
                        @forelse ($recommendations as $item)
                            <li class="rounded-xl bg-amber-50 px-3 py-2 text-xs text-amber-900">{{ $item->message }}</li>
                        @empty
                            <li class="rounded-xl bg-emerald-50 px-3 py-2 text-xs text-emerald-800">Seluruh CP sesuai atau melampaui target proporsional.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </section>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="card p-5">
            <h2 class="card-title mb-3">Heatmap Kehadiran</h2>
            <x-attendance-calendar :calendar="$calendar" route="internships.show" :params="['internship' => $internship->id]" />
        </section>

        <section class="card lg:col-span-2">
            <div class="card-header"><h2 class="card-title">Progres per CP</h2></div>
            <div class="table-wrapper" tabindex="0" role="region" aria-label="Tabel progres Capaian Pembelajaran">
                <table class="data-table">
                    <thead><tr><th scope="col">CP</th><th scope="col">Jam</th><th scope="col" class="w-1/3">Progres</th></tr></thead>
                    <tbody>
                        @foreach ($progress as $row)
                            <tr>
                                <th scope="row" class="font-normal"><span class="font-semibold text-brand-700">{{ $row->code }}</span> <span class="text-slate-600">{{ $row->title }}</span></th>
                                <td data-label="Jam" class="tabular-nums">{{ $row->achieved_hours }} / {{ $row->target_hours }}</td>
                                <td data-label="Progres"><div class="flex items-center gap-2"><x-progress-bar :value="$row->percentage" :marker="round($internship->elapsedRatio() * 100)" :label="$row->code" /><span class="w-12 text-right text-xs tabular-nums">{{ $row->percentage }}%</span></div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <section class="card mt-6">
        <div class="card-header"><h2 class="card-title">Riwayat Jurnal</h2></div>
        <div class="table-wrapper" tabindex="0" role="region" aria-label="Tabel riwayat jurnal">
            <table class="data-table">
                <thead><tr><th scope="col">Tanggal</th><th scope="col">Kegiatan</th><th scope="col">CP</th><th scope="col">Durasi</th><th scope="col">Status</th></tr></thead>
                <tbody>
                    @forelse ($journals as $journal)
                        <tr>
                            <th scope="row" class="font-medium whitespace-nowrap">{{ $journal->date->translatedFormat('d M Y') }}</th>
                            <td data-label="Kegiatan"><p class="font-medium text-slate-800">{{ $journal->title }}</p><p class="line-clamp-1 text-xs text-slate-500">{{ $journal->description }}</p></td>
                            <td data-label="CP"><div class="flex flex-wrap justify-end gap-1 sm:justify-start">@foreach ($journal->competencies as $competency)<span class="badge bg-brand-50 text-brand-700 ring-brand-200">{{ $competency->code }}</span>@endforeach</div></td>
                            <td data-label="Durasi" class="tabular-nums">{{ $journal->duration_hours }} jam</td>
                            <td data-label="Status"><x-status-badge :status="$journal->status" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-empty-state title="Belum ada jurnal" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3">{{ $journals->links() }}</div>
    </section>
</x-layouts.dashboard>
