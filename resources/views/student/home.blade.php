<x-layouts.student title="Beranda">
    {{-- Status presensi hari ini --}}
    <section class="card overflow-hidden">
        <div class="p-4">
            <p class="text-xs font-medium text-slate-500">{{ now()->translatedFormat('l, d F Y') }}</p>
            <p class="mt-0.5 text-base font-semibold text-slate-900">{{ $internship->company->name }}</p>
            <p class="text-xs text-slate-500">Mentor: {{ $internship->mentor->name }} · Guru: {{ $internship->teacher->name }}</p>
        </div>

        <div class="flex items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/60 px-4 py-3">
            @if ($today)
                <div class="flex items-center gap-2">
                    <x-status-badge :status="$today->status" />
                    <span class="text-xs text-slate-600">
                        Masuk {{ substr($today->check_in ?? '-', 0, 5) }}
                        @if ($today->check_out) · Pulang {{ substr($today->check_out, 0, 5) }} @endif
                    </span>
                </div>
                @if (! $today->check_out && $today->check_in)
                    <a href="{{ route('student.attendance.index') }}" class="btn btn-secondary btn-sm">Presensi pulang</a>
                @endif
            @else
                <p class="text-sm text-slate-600">Anda belum presensi hari ini.</p>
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
                <p class="text-xs text-slate-500">Jurnal terkunci otomatis setelah H+{{ config('vokatia.journal_window_days') }}</p>
            </div>
            <x-heroicon-o-lock-closed class="size-5 text-slate-400" />
        </div>
        <ul class="divide-y divide-slate-100">
            @foreach ($window as $slot)
                <li class="flex items-center justify-between gap-3 px-4 py-3">
                    <div>
                        <p class="text-sm font-medium text-slate-800">{{ $slot['date']->translatedFormat('l, d M') }}</p>
                        <p class="text-xs text-slate-500">
                            @if ($slot['journal_status'])
                                Jurnal sudah dikirim
                            @elseif ($slot['can_submit'])
                                <span @class(['font-semibold', 'text-rose-600' => $slot['hours_left'] < 24, 'text-amber-600' => $slot['hours_left'] >= 24])>
                                    Sisa {{ $slot['hours_left'] }} jam
                                </span> sebelum terkunci
                            @elseif ($slot['attendance_status'])
                                {{ $slot['attendance_status']->label() }} — tidak perlu jurnal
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
                        <span class="badge bg-slate-100 text-slate-500 ring-slate-200">—</span>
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
                <dl class="mt-2 space-y-1.5">
                    @foreach (\App\Data\HealthScore::componentLabels() as $key => $label)
                        <div class="flex items-center gap-2 text-xs">
                            <dt class="w-28 shrink-0 text-slate-500">{{ $label }}</dt>
                            <dd class="flex-1"><x-progress-bar :value="$health->components[$key] * 100" :label="$label" /></dd>
                            <dd class="w-9 text-right font-medium text-slate-700 tabular-nums">{{ round($health->components[$key] * 100) }}%</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </div>
    </section>

    {{-- Ringkasan jurnal --}}
    <section class="mt-4 grid grid-cols-3 gap-3">
        <a href="{{ route('student.journals.index', ['status' => 'approved']) }}" class="card p-3 text-center">
            <p class="text-lg font-bold text-brand-700 tabular-nums">{{ rtrim(rtrim(number_format($approvedHours, 1, ',', '.'), '0'), ',') }}</p>
            <p class="text-[11px] text-slate-500">Jam tervalidasi</p>
        </a>
        <a href="{{ route('student.journals.index', ['status' => 'pending']) }}" class="card p-3 text-center">
            <p class="text-lg font-bold text-amber-600 tabular-nums">{{ $pendingCount }}</p>
            <p class="text-[11px] text-slate-500">Menunggu</p>
        </a>
        <a href="{{ route('student.journals.index', ['status' => 'revision']) }}" class="card p-3 text-center">
            <p class="text-lg font-bold text-rose-600 tabular-nums">{{ $revisionCount }}</p>
            <p class="text-[11px] text-slate-500">Perlu revisi</p>
        </a>
    </section>

    {{-- Rekomendasi Fokus Belajar --}}
    @if ($recommendations->isNotEmpty())
        <section class="card mt-4">
            <div class="card-header">
                <h2 class="card-title flex items-center gap-2"><x-heroicon-o-light-bulb class="size-5 text-amber-500" /> Rekomendasi Fokus Belajar</h2>
                <a href="{{ route('student.competencies.index') }}" class="text-xs font-semibold text-brand-600">Lihat radar</a>
            </div>
            <ul class="divide-y divide-slate-100">
                @foreach ($recommendations as $item)
                    <li class="px-4 py-3">
                        <p class="text-sm font-medium text-slate-800"><span class="text-brand-700">{{ $item->code }}</span> · {{ $item->title }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $item->message }}</p>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</x-layouts.student>
