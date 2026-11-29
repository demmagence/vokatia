@props(['label', 'value', 'hint' => null, 'icon' => 'heroicon-o-chart-bar', 'tone' => 'brand'])

@php
    $tones = [
        'brand' => 'bg-brand-50 text-brand-600',
        'amber' => 'bg-amber-50 text-amber-600',
        'sky' => 'bg-sky-50 text-sky-600',
        'rose' => 'bg-rose-50 text-rose-600',
        'violet' => 'bg-violet-50 text-violet-600',
    ];
@endphp

<div {{ $attributes->class('card p-5') }}>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="truncate text-sm font-medium text-slate-500">{{ $label }}</p>
            <p class="mt-1 text-2xl font-bold tracking-tight text-slate-900 tabular-nums">{{ $value }}</p>
        </div>
        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl {{ $tones[$tone] ?? $tones['brand'] }}">
            <x-dynamic-component :component="$icon" class="size-5" />
        </span>
    </div>
    @if ($hint)
        <p class="mt-2 text-xs text-slate-500">{{ $hint }}</p>
    @endif
</div>
