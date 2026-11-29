@props(['value', 'max' => 100, 'marker' => null, 'label' => null])

{{-- Progress bar dengan penanda opsional (mis. target proporsional). --}}
@php
    $percent = $max > 0 ? min(100, round($value / $max * 100, 1)) : 0;
    $color = $marker !== null && $percent < $marker ? 'bg-amber-500' : 'bg-brand-500';
@endphp

<div {{ $attributes->class('relative h-2 w-full overflow-visible rounded-full bg-slate-100') }}
     role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}" @if ($label) aria-label="{{ $label }}" @endif>
    <div class="h-full rounded-full {{ $color }} transition-all" style="width: {{ $percent }}%"></div>
    @if ($marker !== null)
        <div class="absolute -top-1 h-4 w-0.5 rounded bg-slate-500" style="left: {{ min(100, $marker) }}%" title="Target proporsional {{ $marker }}%"></div>
    @endif
</div>
