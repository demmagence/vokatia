<x-layouts.student title="Beranda">
    {{-- Status presensi hari ini --}}
    <section class="card overflow-hidden">
        <div class="p-4">
            <p class="text-[0.8125rem] font-medium text-ink-muted">{{ now()->translatedFormat('l, d F Y') }}</p>
            <h1 class="font-display mt-0.5 text-lg font-bold text-ink">{{ $internship->company->name }}</h1>
            <p class="mt-0.5 text-[0.8125rem] text-ink-muted">Mentor: {{ $internship->mentor->name }} · Guru: {{ $internship->teacher->name }}</p>
        </div>

        <div class="flex items-center justify-between gap-3 border-t border-[#ecefe9] bg-[#f9faf8] px-4 py-3">
            @if ($today)
                <div class="flex items-center gap-2">
                    <x-status-badge :status="$today->status" />
                    <span class="text-[0.8125rem] text-ink-muted tabular-nums">
                        Masuk {{ substr($today->check_in ?? '-', 0, 5) }}
                        @if ($today->check_out) · Pulang {{ substr($today->check_out, 0, 5) }} @endif
                    </span>
                </div>
                @if (! $today->check_out && $today->check_in)
                    <a href="{{ route('student.attendance.index') }}" class="btn btn-secondary btn-sm">Presensi pulang</a>
                @endif
            @else
                <p class="text-[0.875rem] text-ink-muted">Anda belum presensi hari ini.</p>
                <a href="{{ route('student.attendance.index') }}" class="btn btn-primary btn-sm">
                    <x-heroicon-o-map-pin class="size-4" /> Presensi
                </a>
            @endif
        </div>
    </section>

    {{-- Countdown Anti-Rapel --}}
    <section class="card mt-4">
        <div class="card-header">
            <div>
                <h2 class="card-title">Jendela Pengisian Jurnal</h2>
                <p class="text-[0.8125rem] text-ink-muted">Jurnal terkunci otomatis setelah H+{{ config('vokatia.journal_window_days') }}</p>
            </div>
            <x-heroicon-o-lock-closed class="size-5 text-ink-muted" />
        </div>
        <ul class="divide-y divide-[#ecefe9]">
            @foreach ($window as $slot)
                <li class="flex items-center justify-between gap-3 px-4 py-3">
                    <div>
                        <p class="text-[0.875rem] font-medium text-ink">{{ $slot['date']->translatedFormat('l, d M') }}</p>
                        <p class="text-[0.8125rem] text-ink-muted">
                            @if ($slot['journal_status'])
                                Jurnal sudah dikirim
                            @elseif ($slot['can_submit'])
                                <span @class(['font-semibold tabular-nums', 'text-rose-600' => $slot['hours_left'] < 24, 'text-amber-700' => $slot['hours_left'] >= 24])>
                                    Sisa {{ $slot['hours_left'] }} jam
                                </span> sebelum terkunci
                            @elseif ($slot['attendance_status'])
                                {{ $slot['attendance_status']->label() }}, tidak perlu jurnal
                            @else
                                Belum ada presensi
                            @endif
                        </p>
                    </div>
                    @if ($slot['journal_status'])
                        <x-status-badge :status="$slot['journal_status']" />
                    @elseif ($slot['can_submit'])
                        <a href="{{ route('student.journals.create', ['date' => $slot['date']->toDateString()]) }}" class="btn btn-primary btn-sm">Isi jurnal</a>
                    @else
                        <span class="text-[0.8125rem] font-medium text-ink-muted">Tutup</span>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>

    {{-- Skor Kesehatan PKL --}}
    <section class="card mt-4 p-4">
        <div class="flex items-center gap-4">
            <x-health-ring :health="$health" :size="88" />
            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-2">
                    <h2 class="card-title">Skor Kesehatan PKL</h2>
                    <x-status-badge :status="$health" />
                </div>
                <dl class="mt-2.5 space-y-1.5">
                    @foreach (\App\Data\HealthScore::componentLabels() as $key => $label)
                        <div class="flex items-center gap-2 text-[0.8125rem]">
                            <dt class="w-28 shrink-0 text-ink-muted">{{ $label }}</dt>
                            <dd class="flex-1"><x-progress-bar :value="$health->components[$key] * 100" :label="$label" /></dd>
                            <dd class="w-10 text-right font-medium text-ink tabular-nums">{{ round($health->components[$key] * 100) }}%</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </div>
    </section>

    {{-- Ringkasan jurnal (grid ber-divider tanpa nested card) --}}
    <section class="card mt-4 grid grid-cols-3 divide-x divide-[#ecefe9] overflow-hidden">
        <a href="{{ route('student.journals.index', ['status' => 'approved']) }}" class="p-3.5 text-center transition-[background-color] duration-150 hover:bg-[#f9faf8]">
            <p class="font-display text-xl font-bold text-brand-700 tabular-nums">{{ rtrim(rtrim(number_format($approvedHours, 1, ',', '.'), '0'), ',') }}</p>
            <p class="mt-0.5 text-[0.75rem] text-ink-muted">Jam valid</p>
        </a>
        <a href="{{ route('student.journals.index', ['status' => 'pending']) }}" class="p-3.5 text-center transition-[background-color] duration-150 hover:bg-[#f9faf8]">
            <p class="font-display text-xl font-bold text-amber-700 tabular-nums">{{ $pendingCount }}</p>
            <p class="mt-0.5 text-[0.75rem] text-ink-muted">Menunggu</p>
        </a>
        <a href="{{ route('student.journals.index', ['status' => 'revision']) }}" class="p-3.5 text-center transition-[background-color] duration-150 hover:bg-[#f9faf8]">
            <p class="font-display text-xl font-bold text-rose-600 tabular-nums">{{ $revisionCount }}</p>
            <p class="mt-0.5 text-[0.75rem] text-ink-muted">Perlu revisi</p>
        </a>
    </section>

    {{-- Rekomendasi Fokus Belajar --}}
    @if ($recommendations->isNotEmpty())
        <section class="card mt-4">
            <div class="card-header">
                <h2 class="card-title flex items-center gap-2"><x-heroicon-o-light-bulb class="size-5 text-amber-600" /> Rekomendasi Fokus Belajar</h2>
                <a href="{{ route('student.competencies.index') }}" class="text-[0.8125rem] font-semibold text-brand-700 hover:underline">Lihat radar</a>
            </div>
            <ul class="divide-y divide-[#ecefe9]">
                @foreach ($recommendations as $item)
                    <li class="px-4 py-3">
                        <p class="text-[0.875rem] font-medium text-ink"><span class="cp-code">{{ $item->code }}</span> · {{ $item->title }}</p>
                        <p class="mt-0.5 text-[0.8125rem] text-ink-muted">{{ $item->message }}</p>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</x-layouts.student>
