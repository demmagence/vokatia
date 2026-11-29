<x-layouts.dashboard title="Dashboard Guru Pembimbing">
    <div class="mb-6">
        <h1 class="page-title">Monitoring Siswa Bimbingan</h1>
        <p class="muted mt-1">Diurutkan dari Skor Kesehatan PKL terendah agar siswa yang membutuhkan perhatian langsung terlihat.</p>
    </div>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-stat-card label="Siswa Bimbingan" :value="$summary['students']" icon="heroicon-o-users" />
        <x-stat-card label="Perusahaan" :value="$summary['companies']" icon="heroicon-o-building-office-2" />
        <x-stat-card label="Kehadiran Hari Ini" :value="$summary['today_attendance_rate'].'%'" icon="heroicon-o-finger-print" />
        <x-stat-card label="Siswa Berisiko" :value="$categoryCounts->get('risk', 0)" icon="heroicon-o-exclamation-triangle" tone="rose" hint="Skor di bawah {{ config('vokatia.health_thresholds.warning') }}" />
    </div>

    <section class="card mt-6">
        <div class="card-header flex-wrap">
            <h2 class="card-title">Daftar Siswa</h2>
            <nav aria-label="Filter kategori kesehatan">
                <div class="segmented">
                    <a href="{{ route('teacher.dashboard') }}" @class(['segmented-item', 'segmented-item-active' => $filter === null])>Semua</a>
                    <a href="{{ route('teacher.dashboard', ['filter' => 'risk']) }}" @class(['segmented-item', 'segmented-item-active' => $filter === 'risk'])>Berisiko ({{ $categoryCounts->get('risk', 0) }})</a>
                    <a href="{{ route('teacher.dashboard', ['filter' => 'warning']) }}" @class(['segmented-item', 'segmented-item-active' => $filter === 'warning'])>Perlu Perhatian ({{ $categoryCounts->get('warning', 0) }})</a>
                    <a href="{{ route('teacher.dashboard', ['filter' => 'healthy']) }}" @class(['segmented-item', 'segmented-item-active' => $filter === 'healthy'])>Sehat ({{ $categoryCounts->get('healthy', 0) }})</a>
                </div>
            </nav>
        </div>
        <div class="table-wrapper" tabindex="0" role="region" aria-label="Daftar siswa bimbingan beserta skor kesehatan PKL">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Siswa</th><th scope="col">Perusahaan</th><th scope="col">Skor</th>
                        <th scope="col">Kehadiran</th><th scope="col">Disiplin Jurnal</th><th scope="col">Ketercapaian CP</th><th scope="col"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $internship)
                        @php $score = $scores->get($internship->id); @endphp
                        <tr>
                            <th scope="row" class="font-normal">
                                <div class="flex items-center gap-3">
                                    <x-avatar :user="$internship->student" />
                                    <div class="text-left">
                                        <p class="font-semibold text-ink">{{ $internship->student->name }}</p>
                                        <p class="text-[0.8125rem] text-ink-muted">{{ $internship->student->studentProfile->class_name }} · {{ $internship->student->studentProfile->department->code }}</p>
                                    </div>
                                </div>
                            </th>
                            <td data-label="Perusahaan"><p>{{ $internship->company->name }}</p><p class="text-[0.8125rem] text-ink-muted">{{ $internship->company->city }}</p></td>
                            <td data-label="Skor"><span class="mr-2 font-bold text-ink tabular-nums">{{ $score->score }}</span><x-status-badge :status="$score" /></td>
                            <td data-label="Kehadiran" class="tabular-nums">{{ round($score->components['attendance'] * 100) }}%</td>
                            <td data-label="Disiplin jurnal" class="tabular-nums">{{ round($score->components['journal_discipline'] * 100) }}%</td>
                            <td data-label="Ketercapaian CP" class="tabular-nums">{{ round($score->components['competency'] * 100) }}%</td>
                            <td><a href="{{ route('internships.show', $internship) }}" class="btn btn-secondary btn-sm">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><x-empty-state title="Tidak ada siswa pada kategori ini" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card mt-6 p-5">
        <h2 class="card-title">Tren Presensi Siswa Bimbingan (10 hari kerja)</h2>
        <div x-data="trendChart(@js($trend))" class="mt-3 h-64"><canvas x-ref="canvas" role="img" aria-label="Grafik tren presensi siswa bimbingan"></canvas></div>
    </section>
</x-layouts.dashboard>
