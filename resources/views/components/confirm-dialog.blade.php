@props(['id', 'title', 'action', 'message', 'confirm' => 'Hapus', 'method' => 'DELETE'])

{{-- Dialog konfirmasi native (<dialog> + showModal) untuk aksi destruktif. --}}
<button type="button" onclick="document.getElementById('{{ $id }}').showModal()" {{ $attributes->class('btn-ghost btn btn-sm text-rose-600 hover:bg-rose-50') }}>
    {{ $slot->isEmpty() ? 'Hapus' : $slot }}
</button>

<dialog id="{{ $id }}" class="dialog" closedby="any" aria-labelledby="{{ $id }}-title">
    <div class="p-6">
        <div class="flex items-start gap-4">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-rose-100 text-rose-600">
                <x-heroicon-o-exclamation-triangle class="size-5" />
            </span>
            <div>
                <h2 id="{{ $id }}-title" class="font-display text-base font-semibold text-ink">{{ $title }}</h2>
                <p class="mt-1 text-[0.875rem] text-ink-muted">{{ $message }}</p>
            </div>
        </div>
        <div class="mt-6 flex justify-end gap-2">
            <form method="dialog">
                <button class="btn btn-secondary" autofocus>Batal</button>
            </form>
            <form method="POST" action="{{ $action }}">
                @csrf
                @method($method)
                <button class="btn btn-danger">{{ $confirm }}</button>
            </form>
        </div>
    </div>
</dialog>
