<x-layouts.guest title="Offline">
    <main class="flex min-h-dvh flex-col items-center justify-center px-6 text-center">
        <span class="flex size-14 items-center justify-center rounded-full bg-surface-subtle text-ink-muted">
            <x-heroicon-o-signal-slash class="size-7" />
        </span>
        <h1 class="font-display mt-4 text-xl font-bold text-ink">Anda sedang offline</h1>
        <p class="mt-2 max-w-sm text-[0.9375rem] text-ink-muted">Presensi dan jurnal membutuhkan koneksi internet agar lokasi dan waktu tercatat akurat di server. Periksa koneksi Anda lalu coba lagi.</p>
        <button type="button" onclick="location.reload()" class="btn btn-primary mt-6">Coba lagi</button>
    </main>
</x-layouts.guest>
