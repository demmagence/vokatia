@props(['title', 'description' => null, 'icon' => 'heroicon-o-inbox'])

<div {{ $attributes->class('flex flex-col items-center justify-center px-6 py-10 text-center') }}>
    <span class="flex size-11 items-center justify-center rounded-full bg-surface-subtle text-ink-muted">
        <x-dynamic-component :component="$icon" class="size-5" />
    </span>
    <p class="mt-3 text-[0.9375rem] font-semibold text-ink">{{ $title }}</p>
    @if ($description)
        <p class="mt-1 max-w-sm text-[0.875rem] text-ink-muted">{{ $description }}</p>
    @endif
    {{ $slot }}
</div>
