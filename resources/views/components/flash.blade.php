{{-- Notifikasi kilat (flash) + pesan pelanggaran aturan bisnis dari BusinessRuleException. --}}
@php
    $messages = collect([
        'success' => session('success'),
        'warning' => session('warning'),
        'error' => session('error') ?? $errors->first('business'),
    ])->filter();

    $styles = [
        'success' => ['bg-emerald-50 text-emerald-900 ring-emerald-200', 'heroicon-o-check-circle'],
        'warning' => ['bg-amber-50 text-amber-900 ring-amber-200', 'heroicon-o-exclamation-triangle'],
        'error' => ['bg-rose-50 text-rose-900 ring-rose-200', 'heroicon-o-x-circle'],
    ];
@endphp

@foreach ($messages as $type => $message)
    <div x-data="{ show: true }" x-show="show" x-transition.opacity
         role="{{ $type === 'error' ? 'alert' : 'status' }}"
         class="mb-4 flex items-start gap-3 rounded-xl px-4 py-3 text-[0.875rem] ring-1 {{ $styles[$type][0] }}">
        <x-dynamic-component :component="$styles[$type][1]" class="mt-0.5 size-5 shrink-0" />
        <p class="flex-1">{{ $message }}</p>
        <button type="button" @click="show = false" class="shrink-0 opacity-60 transition-[opacity] duration-150 hover:opacity-100" aria-label="Tutup pesan">
            <x-heroicon-o-x-mark class="size-4" />
        </button>
    </div>
@endforeach
