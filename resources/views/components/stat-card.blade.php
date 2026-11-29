@props(['label', 'value', 'hint' => null, 'icon' => 'heroicon-o-chart-bar', 'tone' => 'brand'])

@php
    $accent = match ($tone) {
        'rose' => 'border-l-[3px] border-l-rose-500',
        'amber' => 'border-l-[3px] border-l-amber-500',
        default => '',
    };
@endphp

<div {{ $attributes->class(['card p-5', $accent]) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="truncate text-[0.8125rem] font-medium text-ink-muted">{{ $label }}</p>
            <p class="font-display mt-1.5 text-2xl font-bold tracking-tight text-ink tabular-nums sm:text-[1.75rem]">{{ $value }}</p>
        </div>
        <x-dynamic-component :component="$icon" class="size-5 shrink-0 text-ink-muted/70" aria-hidden="true" />
    </div>
    @if ($hint)
        <p class="mt-2 text-[0.8125rem] text-ink-muted">{{ $hint }}</p>
    @endif
</div>
