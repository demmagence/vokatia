<x-layouts.dashboard title="Dashboard Analitik">
    <div class="mb-6">
        <h1 class="page-title">Dashboard Analitik PKL</h1>
        <p class="muted mt-1">{{ config('vokatia.school_name') }} · Data per {{ now()->translatedFormat('l, d F Y H:i') }}</p>
    </div>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
        <x-stat-card label="Siswa PKL Aktif" :value="$summary['active_internships']" icon="heroicon-o-users" />
        <x-stat-card label="Perusahaan Mitra" :value="$summary['companies']" icon="heroicon-o-building-office-2" />
        <x-stat-card label="Kehadiran Hari Ini" :value="$summary['today_attendance_rate'].'%'" icon="heroicon-o-finger-print" />
        <x-stat-card label="Jurnal Menunggu" :value="$summary['pending_journals']" icon="heroicon-o-clipboard-document-check" tone="amber" />
        <x-stat-card label="Siswa Berisiko" :value="$categoryCounts->get('risk', 0)" icon="heroicon-o-exclamation-triangle" tone="rose" class="col-span-2 lg:col-span-1" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="card p-5 lg:col-span-2">
            <h2 class="card-title">Tren Presensi Harian (14 hari)</h2>
            <div x-data="trendChart(@js($trend))" class="mt-3 h-72"><canvas x-ref="canvas" role="img" aria-label="Grafik batang bertumpuk tren presensi harian per status"></canvas></div>
        </section>

        <section class="card p-5">
            <h2 class="card-title">Status Presensi Hari Ini</h2>
            <div x-data="donutChart(@js(array_keys($todayBreakdown)), @js(array_values($todayBreakdown)))" class="mt-3 h-72">
                <canvas x-ref="canvas" role="img" aria-label="Komposisi status presensi hari ini"></canvas>
            </div>
        </section>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        {{-- Ketercapaian CP per jurusan --}}
        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Ketercapaian CP per Jurusan</h2>
                <span class="text-[0.8125rem] text-ink-muted">Jam tervalidasi / target</span>
            </div>
            <ul class="space-y-4 p-5">
                @foreach ($departments as $department)
                    <li>
                        <div class="mb-1.5 flex items-center justify-between text-[0.875rem]">
                            <p><span class="cp-code">{{ $department->code }}</span> <span class="text-ink-muted">{{ $department->name }}</span></p>
                            <p class="font-semibold text-ink tabular-nums">{{ $department->achievement ?? 0 }}%</p>
                        </div>
                        <x-progress-bar :value="$department->achievement ?? 0" :label="$department->code" />
                        <p class="mt-1 text-[0.8125rem] text-ink-muted tabular-nums">{{ $department->students }} siswa aktif</p>
                    </li>
                @endforeach
            </ul>
        </section>

        {{-- CP paling tertinggal --}}
        <section class="card">
            <div class="card-header">
                <h2 class="card-title">5 CP dengan Ketercapaian Terendah</h2>
                <span class="text-[0.8125rem] text-ink-muted">Insight link & match</span>
            </div>
            <div class="table-wrapper" tabindex="0" role="region" aria-label="Tabel CP dengan ketercapaian terendah">
                <table class="data-table">
                    <thead><tr><th scope="col">Capaian Pembelajaran</th><th scope="col">Rata-rata jam</th><th scope="col">Capaian</th></tr></thead>
                    <tbody>
                        @foreach ($weakestCompetencies as $competency)
                            <tr>
                                <th scope="row" class="font-normal"><span class="cp-code">{{ $competency->code }}</span> <span class="text-ink">{{ $competency->title }}</span></th>
                                <td data-label="Rata-rata jam" class="tabular-nums">{{ $competency->avg_hours }} / {{ $competency->target_hours }}</td>
                                <td data-label="Capaian"><span class="badge bg-rose-50 text-rose-700 ring-rose-200 tabular-nums">{{ $competency->achievement }}%</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        {{-- Leaderboard perusahaan --}}
        <section class="card">
            <div class="card-header"><h2 class="card-title">Leaderboard Perusahaan Mitra</h2></div>
            <div class="table-wrapper" tabindex="0" role="region" aria-label="Leaderboard perusahaan mitra">
                <table class="data-table">
                    <thead><tr><th scope="col">Perusahaan</th><th scope="col">Siswa</th><th scope="col">Kehadiran</th><th scope="col">Jam Tervalidasi</th></tr></thead>
                    <tbody>
                        @foreach ($leaderboard as $index => $company)
                            <tr>
                                <th scope="row" class="font-normal">
                                    <div class="flex items-center gap-3 text-left">
                                        <span @class(['flex size-7 shrink-0 items-center justify-center rounded-full text-[0.8125rem] font-bold tabular-nums', 'bg-amber-100 text-amber-800' => $index === 0, 'bg-surface-subtle text-ink-muted' => $index > 0])>{{ $index + 1 }}</span>
                                        <div><p class="font-semibold text-ink">{{ $company->name }}</p><p class="text-[0.8125rem] text-ink-muted">{{ $company->city }}</p></div>
                                    </div>
                                </th>
                                <td data-label="Siswa" class="tabular-nums">{{ $company->students }}</td>
                                <td data-label="Kehadiran" class="tabular-nums">{{ $company->attendance_rate ?? 0 }}%</td>
                                <td data-label="Jam tervalidasi" class="tabular-nums">{{ number_format((float) $company->approved_hours, 1, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Siswa perlu perhatian --}}
        <section class="card">
            <div class="card-header"><h2 class="card-title">Siswa Perlu Perhatian</h2></div>
            <ul class="divide-y divide-[#ecefe9]">
                @forelse ($atRisk as $internship)
                    @php $score = $scores->get($internship->id); @endphp
                    <li>
                        <a href="{{ route('internships.show', $internship) }}" class="flex items-center gap-3 px-5 py-3 transition-[background-color] duration-150 hover:bg-[#f9faf8]">
                            <x-avatar :user="$internship->student" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-[0.875rem] font-semibold text-ink">{{ $internship->student->name }}</p>
                                <p class="truncate text-[0.8125rem] text-ink-muted">{{ $internship->company->name }} · Guru: {{ $internship->teacher->name }}</p>
                            </div>
                            <span class="font-bold text-ink tabular-nums">{{ $score->score }}</span>
                            <x-status-badge :status="$score" />
                        </a>
                    </li>
                @empty
                    <li><x-empty-state title="Semua siswa dalam kondisi sehat" icon="heroicon-o-face-smile" /></li>
                @endforelse
            </ul>
        </section>
    </div>
</x-layouts.dashboard>
