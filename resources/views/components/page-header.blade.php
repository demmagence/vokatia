@props(['title', 'description' => null, 'createRoute' => null, 'createLabel' => 'Tambah'])

{{-- Header halaman admin: judul, deskripsi, dan tombol tambah. --}}
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h1 class="page-title">{{ $title }}</h1>
        @if ($description)
            <p class="muted mt-1">{{ $description }}</p>
        @endif
    </div>
    <div class="flex flex-wrap items-center gap-2">
        {{ $slot }}
        @if ($createRoute)
            <a href="{{ $createRoute }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" /> {{ $createLabel }}</a>
        @endif
    </div>
</div>
