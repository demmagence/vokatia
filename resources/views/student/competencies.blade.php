<x-layouts.student title="Kompetensi" heading="Peta Kompetensi">
    <section class="card p-4">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h1 class="card-title">Radar Kesenjangan Kompetensi</h1>
                <p class="mt-0.5 text-[0.8125rem] text-ink-muted">Periode PKL berjalan <strong class="tabular-nums">{{ $elapsedPercent }}%</strong>. Garis putus menunjukkan target proporsional.</p>
            </div>
            @can('downloadCertificate', $internship)
                <a href="{{ route('certificates.download', $internship) }}" class="btn btn-secondary btn-sm shrink-0">
                    <x-heroicon-o-trophy class="size-4" /> Sertifikat
                </a>
            @endcan
        </div>
        <x-radar-chart :data="$radar" height="h-80" class="mt-3" />
    </section>

    @if ($recommendations->isNotEmpty())
        <section class="card mt-4 border-l-[3px] border-l-amber-500 p-4">
            <h2 class="card-title flex items-center gap-2"><x-heroicon-o-light-bulb class="size-5 text-amber-600" /> Rekomendasi Fokus Belajar</h2>
            <ul class="mt-2 space-y-2 text-[0.875rem] text-ink">
                @foreach ($recommendations as $item)
                    <li>• {{ $item->message }}</li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($summary)
        <section class="card mt-4 overflow-hidden">
            <div class="card-header"><h2 class="card-title">Nilai Akhir PKL</h2></div>
            <div class="grid grid-cols-3 divide-x divide-[#ecefe9] text-center">
                <div class="p-3.5">
                    <p class="font-display text-xl font-bold text-ink tabular-nums">{{ $summary['competency_average'] }}</p>
                    <p class="mt-0.5 text-[0.75rem] text-ink-muted">Rata-rata CP</p>
                </div>
                <div class="p-3.5">
                    <p class="font-display text-xl font-bold text-ink tabular-nums">{{ $summary['attitude'] }}</p>
                    <p class="mt-0.5 text-[0.75rem] text-ink-muted">Sikap</p>
                </div>
                <div class="bg-brand-50/60 p-3.5">
                    <p class="font-display text-xl font-bold text-brand-700 tabular-nums">{{ $summary['final'] }}</p>
                    <p class="mt-0.5 text-[0.75rem] font-medium text-brand-700">{{ $summary['predicate'] }}</p>
                </div>
            </div>
        </section>
    @endif

    <section class="card mt-4">
        <div class="card-header">
            <h2 class="card-title">Progres per Capaian Pembelajaran</h2>
            <span class="text-[0.8125rem] text-ink-muted">Jurnal disetujui</span>
        </div>
        <ul class="divide-y divide-[#ecefe9]">
            @foreach ($progress as $row)
                <li class="px-4 py-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="cp-code">{{ $row->code }}</p>
                            <p class="text-[0.875rem] text-ink">{{ $row->title }}</p>
                        </div>
                        <p class="shrink-0 text-right text-[0.8125rem] text-ink-muted tabular-nums">
                            <span class="text-[0.9375rem] font-semibold text-ink">{{ $row->achieved_hours }}</span>/{{ $row->target_hours }} jam
                        </p>
                    </div>
                    <x-progress-bar :value="$row->percentage" :marker="$elapsedPercent" :label="$row->code" class="mt-2" />
                </li>
            @endforeach
        </ul>
    </section>
</x-layouts.student>
