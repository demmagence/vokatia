<x-layouts.student title="Kompetensi" heading="Peta Kompetensi">
    <section class="card p-4">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 class="card-title">Radar Kesenjangan Kompetensi</h2>
                <p class="text-xs text-slate-500">Periode PKL telah berjalan <strong>{{ $elapsedPercent }}%</strong>. Garis putus-putus = target proporsional.</p>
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
        <section class="card mt-4 border-amber-200 bg-amber-50/50 p-4">
            <h2 class="card-title flex items-center gap-2"><x-heroicon-o-light-bulb class="size-5 text-amber-500" /> Rekomendasi Fokus Belajar</h2>
            <ul class="mt-2 space-y-2">
                @foreach ($recommendations as $item)
                    <li class="text-sm text-slate-700">• {{ $item->message }}</li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($summary)
        <section class="card mt-4 p-4">
            <h2 class="card-title">Nilai Akhir PKL</h2>
            <div class="mt-3 grid grid-cols-3 gap-2 text-center">
                <div class="rounded-xl bg-slate-50 p-3">
                    <p class="text-lg font-bold text-slate-900">{{ $summary['competency_average'] }}</p>
                    <p class="text-[11px] text-slate-500">Rata-rata CP</p>
                </div>
                <div class="rounded-xl bg-slate-50 p-3">
                    <p class="text-lg font-bold text-slate-900">{{ $summary['attitude'] }}</p>
                    <p class="text-[11px] text-slate-500">Sikap</p>
                </div>
                <div class="rounded-xl bg-brand-50 p-3">
                    <p class="text-lg font-bold text-brand-700">{{ $summary['final'] }}</p>
                    <p class="text-[11px] text-brand-700">{{ $summary['predicate'] }}</p>
                </div>
            </div>
        </section>
    @endif

    <section class="card mt-4">
        <div class="card-header">
            <h2 class="card-title">Progres per Capaian Pembelajaran</h2>
            <span class="text-xs text-slate-500">Hanya jurnal disetujui</span>
        </div>
        <ul class="divide-y divide-slate-100">
            @foreach ($progress as $row)
                <li class="px-4 py-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-brand-700">{{ $row->code }}</p>
                            <p class="text-sm text-slate-800">{{ $row->title }}</p>
                        </div>
                        <p class="shrink-0 text-right text-xs text-slate-500 tabular-nums">
                            <span class="text-sm font-semibold text-slate-900">{{ $row->achieved_hours }}</span>/{{ $row->target_hours }} jam
                        </p>
                    </div>
                    <x-progress-bar :value="$row->percentage" :marker="$elapsedPercent" :label="$row->code" class="mt-2" />
                </li>
            @endforeach
        </ul>
    </section>
</x-layouts.student>
