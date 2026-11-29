<x-layouts.dashboard title="Peta Sebaran PKL">
    <div class="mb-4">
        <h1 class="page-title">Peta Sebaran Penempatan PKL</h1>
        <p class="muted mt-1">{{ $markers->count() }} perusahaan · {{ $markers->sum('students_count') }} siswa aktif. Klik penanda untuk melihat daftar siswa.</p>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="card overflow-hidden lg:col-span-2" x-data="placementMap(@js($markers))">
            <div x-ref="map" class="h-[32rem] w-full bg-surface-subtle" role="img" aria-label="Peta sebaran perusahaan tempat PKL"></div>
        </section>

        <section class="card">
            <div class="card-header"><h2 class="card-title">Daftar Perusahaan</h2></div>
            <ul class="max-h-[32rem] divide-y divide-[#ecefe9] overflow-y-auto">
                @forelse ($markers->sortByDesc('students_count') as $marker)
                    <li class="px-5 py-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate text-[0.9375rem] font-semibold text-ink">{{ $marker['name'] }}</p>
                                <p class="text-[0.8125rem] text-ink-muted">{{ $marker['sector'] }} · {{ $marker['city'] }}</p>
                            </div>
                            <span class="text-[0.8125rem] font-semibold text-brand-700 tabular-nums">{{ $marker['students_count'] }} siswa</span>
                        </div>
                    </li>
                @empty
                    <x-empty-state title="Belum ada penempatan aktif" icon="heroicon-o-map" />
                @endforelse
            </ul>
        </section>
    </div>
</x-layouts.dashboard>
