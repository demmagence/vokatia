<x-layouts.dashboard :title="'Detail Siswa: '.$internship->student->name">
    @php $profile = $internship->student->studentProfile; @endphp

    {{-- Header identitas --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-4">
            <x-avatar :user="$internship->student" size="size-14" class="text-base" />
            <div>
                <h1 class="page-title">{{ $internship->student->name }}</h1>
                <p class="muted">{{ $profile->nis }} · {{ $profile->class_name }} · {{ $profile->department->code }}, {{ $internship->company->name }}</p>
                <p class="text-[0.8125rem] text-ink-muted tabular-nums">
                    Periode {{ $internship->start_date->translatedFormat('d M Y') }} s.d. {{ $internship->end_date->translatedFormat('d M Y') }}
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
                            <div class="flex justify-between text-[0.8125rem]"><dt class="text-ink-muted">{{ $label }}</dt><dd class="font-medium text-ink tabular-nums">{{ round($health->components[$key] * 100) }}%</dd></div>
                            <x-progress-bar :value="$health->components[$key] * 100" :label="$label" class="mt-1" />
                        </div>
                    @endforeach
                </dl>
            </div>
            @if ($summary)
                <div class="mt-5 rounded-lg border border-brand-200 bg-brand-50/70 p-3 text-[0.875rem] text-brand-900">
                    Nilai akhir <strong class="tabular-nums">{{ $summary['final'] }}</strong> ({{ $summary['predicate'] }}): rata-rata CP {{ $summary['competency_average'] }}, sikap {{ $summary['attitude'] }}.
                </div>
            @endif
        </section>

        {{-- Radar --}}
        <section class="card p-5 lg:col-span-2">
            <h2 class="card-title">Radar Kesenjangan Kompetensi</h2>
            <p class="text-[0.8125rem] text-ink-muted">Target proporsional <span class="tabular-nums">{{ round($internship->elapsedRatio() * 100) }}%</span> (berdasarkan waktu PKL berjalan) dibandingkan capaian jam tervalidasi.</p>
            <div class="mt-3 grid gap-4 md:grid-cols-5">
                <x-radar-chart :data="$radar" height="h-72" class="md:col-span-3" />
                <div class="md:col-span-2">
                    <h3 class="flex items-center gap-1.5 text-[0.8125rem] font-semibold text-ink"><x-heroicon-o-light-bulb class="size-4 text-amber-600" /> Rekomendasi Fokus</h3>
                    <ul class="mt-2 space-y-2">
                        @forelse ($recommendations as $item)
                            <li class="rounded-lg border border-amber-200 bg-amber-50/70 px-3 py-2 text-[0.8125rem] text-amber-950">{{ $item->message }}</li>
                        @empty
                            <li class="rounded-lg border border-emerald-200 bg-emerald-50/70 px-3 py-2 text-[0.8125rem] text-emerald-950">Seluruh CP sesuai atau melampaui target proporsional.</li>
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
                    <thead><tr><th scope="col">Capaian Pembelajaran</th><th scope="col">Jam</th><th scope="col" class="w-1/3">Progres</th></tr></thead>
                    <tbody>
                        @foreach ($progress as $row)
                            <tr>
                                <th scope="row" class="font-normal"><span class="cp-code">{{ $row->code }}</span> <span class="text-ink">{{ $row->title }}</span></th>
                                <td data-label="Jam" class="tabular-nums">{{ $row->achieved_hours }} / {{ $row->target_hours }}</td>
                                <td data-label="Progres"><div class="flex items-center gap-2"><x-progress-bar :value="$row->percentage" :marker="round($internship->elapsedRatio() * 100)" :label="$row->code" /><span class="w-12 text-right text-[0.8125rem] tabular-nums">{{ $row->percentage }}%</span></div></td>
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
                <thead><tr><th scope="col">Tanggal</th><th scope="col">Kegiatan</th><th scope="col">Capaian Pembelajaran</th><th scope="col">Durasi</th><th scope="col">Status</th></tr></thead>
                <tbody>
                    @forelse ($journals as $journal)
                        <tr>
                            <th scope="row" class="font-medium whitespace-nowrap tabular-nums">{{ $journal->date->translatedFormat('d M Y') }}</th>
                            <td data-label="Kegiatan"><p class="font-medium text-ink">{{ $journal->title }}</p><p class="line-clamp-1 text-[0.8125rem] text-ink-muted">{{ $journal->description }}</p></td>
                            <td data-label="CP" class="text-[0.8125rem] text-ink-muted">
                                @foreach ($journal->competencies as $competency)
                                    <span class="cp-code">{{ $competency->code }}</span>@if (! $loop->last) · @endif
                                @endforeach
                            </td>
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
