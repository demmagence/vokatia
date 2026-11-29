@props(['health', 'size' => 96])

{{-- Cincin Skor Kesehatan PKL (SVG): keliling lingkaran r=42 ≈ 263.9. --}}
@php
    $circumference = 263.9;
    $offset = $circumference * (1 - $health->score / 100);
@endphp

<div {{ $attributes->class('relative inline-flex shrink-0 items-center justify-center') }} style="width: {{ $size }}px; height: {{ $size }}px"
     role="img" aria-label="Skor Kesehatan PKL {{ $health->score }} dari 100, kategori {{ $health->label() }}">
    <svg viewBox="0 0 100 100" class="size-full -rotate-90">
        <circle cx="50" cy="50" r="42" fill="none" stroke-width="9" class="stroke-surface-subtle" />
        <circle cx="50" cy="50" r="42" fill="none" stroke-width="9" stroke-linecap="round" stroke="currentColor"
                class="{{ $health->strokeColor() }}" stroke-dasharray="{{ $circumference }}" stroke-dashoffset="{{ $offset }}" />
    </svg>
    <span class="absolute flex flex-col items-center leading-none">
        <span class="font-display text-xl font-bold text-ink tabular-nums">{{ $health->score }}</span>
        <span class="mt-0.5 text-[11px] font-medium text-ink-muted">/100</span>
    </span>
</div>
