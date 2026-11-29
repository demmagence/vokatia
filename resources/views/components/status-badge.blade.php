@props(['status'])

{{-- Badge universal: menerima Enum/DTO apa pun yang memiliki method label() dan color(). --}}
<span {{ $attributes->class(['badge', $status->color()]) }}>{{ $status->label() }}</span>
