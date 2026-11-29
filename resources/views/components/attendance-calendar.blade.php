@props(['calendar', 'route', 'params' => []])

{{-- Kalender presensi bulanan berwarna (dipakai siswa & heatmap guru/mentor). --}}
@php
    $month = $calendar['month'];
    $prev = $month->subMonth()->format('Y-m');
    $next = $month->addMonth()->format('Y-m');
    $legend = [
        \App\Enums\AttendanceStatus::Present, \App\Enums\AttendanceStatus::Late, \App\Enums\AttendanceStatus::Offsite,
        \App\Enums\AttendanceStatus::Permit, \App\Enums\AttendanceStatus::Sick, \App\Enums\AttendanceStatus::Absent,
    ];
@endphp

<div {{ $attributes }}>
    <div class="mb-3 flex items-center justify-between">
        <a href="{{ route($route, [...$params, 'month' => $prev]) }}" class="btn-ghost btn btn-sm" aria-label="Bulan sebelumnya">
            <x-heroicon-o-chevron-left class="size-4" />
        </a>
        <p class="text-sm font-semibold text-slate-900">{{ $month->translatedFormat('F Y') }}</p>
        <a href="{{ route($route, [...$params, 'month' => $next]) }}" class="btn-ghost btn btn-sm" aria-label="Bulan berikutnya">
            <x-heroicon-o-chevron-right class="size-4" />
        </a>
    </div>

    <div class="grid grid-cols-7 gap-1 text-center text-[11px] font-medium text-slate-400">
        @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $day)
            <span class="py-1">{{ $day }}</span>
        @endforeach
    </div>

    <div class="grid grid-cols-7 gap-1">
        @foreach ($calendar['weeks'] as $week)
            @foreach ($week as $day)
                @php
                    $classes = match (true) {
                        ! $day['in_month'] => 'text-slate-300',
                        $day['status'] !== null => $day['status']->calendarColor(),
                        $day['in_period'] && ! $day['date']->isWeekend() && $day['date']->isPast() && ! $day['is_today'] => 'bg-slate-100 text-slate-400',
                        default => 'text-slate-600',
                    };
                @endphp
                <span @class(['flex aspect-square items-center justify-center rounded-lg text-xs font-semibold tabular-nums', $classes, 'ring-2 ring-brand-500 ring-offset-1' => $day['is_today']])
                      title="{{ $day['date']->translatedFormat('l, d F Y') }}{{ $day['status'] ? ' — '.$day['status']->label() : '' }}">
                    {{ $day['date']->day }}
                </span>
            @endforeach
        @endforeach
    </div>

    <ul class="mt-4 flex flex-wrap gap-x-3 gap-y-1.5 text-[11px] text-slate-600">
        @foreach ($legend as $status)
            <li class="flex items-center gap-1.5">
                <span class="size-2.5 rounded-sm {{ $status->calendarColor() }}"></span>
                {{ $status->label() }} <span class="text-slate-400">({{ $calendar['counts'][$status->value] }})</span>
            </li>
        @endforeach
    </ul>
</div>
