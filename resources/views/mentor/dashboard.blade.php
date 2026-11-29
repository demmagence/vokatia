<x-layouts.dashboard title="Dashboard Mentor">
    <div class="mb-6">
        <h1 class="page-title">Selamat datang, {{ auth()->user()->name }}</h1>
        <p class="muted">Ringkasan siswa PKL yang Anda bimbing hari ini, {{ now()->translatedFormat('l, d F Y') }}.</p>
    </div>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-stat-card label="Siswa Bimbingan" :value="$summary['students']" icon="heroicon-o-users" />
        <x-stat-card label="Kehadiran Hari Ini" :value="$summary['today_attendance_rate'].'%'" icon="heroicon-o-finger-print" tone="sky" />
        <a href="{{ route('mentor.journals.index') }}"><x-stat-card label="Jurnal Menunggu" :value="$summary['pending_journals']" icon="heroicon-o-clipboard-document-check" tone="amber" hint="Klik untuk memvalidasi" /></a>
        <a href="{{ route('mentor.attendances.index') }}"><x-stat-card label="Dinas Luar Pending" :value="$summary['pending_offsite']" icon="heroicon-o-map-pin" tone="rose" hint="Perlu verifikasi" /></a>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="card lg:col-span-2">
            <div class="card-header"><h2 class="card-title">Siswa Bimbingan</h2></div>
            <div class="table-wrapper" tabindex="0" role="region" aria-label="Daftar siswa bimbingan">
                <table class="data-table">
                    <thead><tr><th scope="col">Siswa</th><th scope="col">Skor Kesehatan</th><th scope="col">Jurnal Pending</th><th scope="col"><span class="sr-only">Aksi</span></th></tr></thead>
                    <tbody>
                        @forelse ($students as $internship)
                            @php $score = $scores->get($internship->id); @endphp
                            <tr>
                                <th scope="row" class="font-normal">
                                    <div class="flex items-center gap-3">
                                        <x-avatar :user="$internship->student" />
                                        <div class="text-left">
                                            <p class="font-semibold text-slate-900">{{ $internship->student->name }}</p>
                                            <p class="text-xs text-slate-500">{{ $internship->student->studentProfile->class_name }} · {{ $internship->student->studentProfile->department->code }}</p>
                                        </div>
                                    </div>
                                </th>
                                <td data-label="Skor"><span class="mr-2 font-semibold tabular-nums">{{ $score->score }}</span><x-status-badge :status="$score" /></td>
                                <td data-label="Jurnal pending" class="tabular-nums">{{ $internship->pending_journals_count }}</td>
                                <td><a href="{{ route('internships.show', $internship) }}" class="btn btn-secondary btn-sm">Detail</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><x-empty-state title="Belum ada siswa bimbingan" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Antrean Jurnal Terlama</h2>
                <a href="{{ route('mentor.journals.index') }}" class="text-xs font-semibold text-brand-600">Semua</a>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse ($pendingJournals as $journal)
                    <li class="px-5 py-3">
                        <p class="text-sm font-medium text-slate-800">{{ $journal->title }}</p>
                        <p class="text-xs text-slate-500">{{ $journal->internship->student->name }} · {{ $journal->date->translatedFormat('d M') }} · {{ $journal->duration_hours }} jam</p>
                    </li>
                @empty
                    <li><x-empty-state title="Semua jurnal sudah divalidasi" icon="heroicon-o-check-circle" /></li>
                @endforelse
            </ul>
        </section>
    </div>

    <section class="card mt-6 p-5">
        <h2 class="card-title">Tren Presensi 10 Hari Terakhir</h2>
        <div x-data="trendChart(@js($trend))" class="mt-3 h-64"><canvas x-ref="canvas" role="img" aria-label="Grafik tren presensi harian siswa bimbingan"></canvas></div>
    </section>
</x-layouts.dashboard>
