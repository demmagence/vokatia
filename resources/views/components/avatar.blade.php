@props(['user', 'size' => 'size-9'])

@if ($user->avatarUrl())
    <img src="{{ $user->avatarUrl() }}" alt="" loading="lazy" {{ $attributes->class([$size, 'shrink-0 rounded-full object-cover']) }}>
@else
    <span aria-hidden="true" {{ $attributes->class([$size, 'flex shrink-0 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-700']) }}>
        {{ $user->initials() }}
    </span>
@endif
