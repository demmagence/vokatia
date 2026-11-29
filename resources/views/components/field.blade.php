@props(['label', 'name', 'hint' => null, 'required' => false])

{{-- Pembungkus field form: label, petunjuk (di atas input), slot input, dan pesan error server. --}}
<div {{ $attributes }}>
    <label for="{{ $name }}" class="form-label">
        {{ $label }} @if ($required)<span class="text-rose-500" aria-hidden="true">*</span>@endif
    </label>
    @if ($hint)
        <span id="{{ $name }}-hint" class="form-hint">{{ $hint }}</span>
    @endif
    {{ $slot }}
    @error($name)
        <p id="{{ $name }}-error" class="form-error">{{ $message }}</p>
    @enderror
</div>
