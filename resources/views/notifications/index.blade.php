<x-dynamic-component :component="$layout" title="Notifikasi">
    <div class="mx-auto max-w-2xl">
        <div class="mb-4 flex items-center justify-between gap-3">
            <h1 class="page-title">Notifikasi</h1>
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button class="btn btn-secondary btn-sm">Tandai semua dibaca</button>
            </form>
        </div>

        @php
            $icons = [
                'journal' => ['heroicon-o-book-open', 'bg-sky-100 text-sky-700'],
                'check' => ['heroicon-o-check-circle', 'bg-emerald-100 text-emerald-700'],
                'alert' => ['heroicon-o-exclamation-triangle', 'bg-rose-100 text-rose-700'],
                'location' => ['heroicon-o-map-pin', 'bg-amber-100 text-amber-700'],
            ];
        @endphp

        <div class="card divide-y divide-[#ecefe9] overflow-hidden">
            @forelse ($notifications as $notification)
                @php [$icon, $tone] = $icons[$notification->data['icon'] ?? 'journal'] ?? $icons['journal']; @endphp
                <a href="{{ route('notifications.show', $notification->id) }}" @class(['flex gap-3 px-4 py-3.5 transition-[background-color] duration-150 hover:bg-[#f9faf8]', 'bg-brand-50/40' => $notification->unread()])>
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full {{ $tone }}">
                        <x-dynamic-component :component="$icon" class="size-5" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="flex items-center gap-2 text-[0.875rem] font-semibold text-ink">
                            {{ $notification->data['title'] }}
                            @if ($notification->unread()) <span class="size-2 rounded-full bg-brand-600" aria-label="Belum dibaca"></span> @endif
                        </p>
                        <p class="text-[0.875rem] text-ink-muted">{{ $notification->data['message'] }}</p>
                        <p class="mt-0.5 text-[0.75rem] text-ink-muted/80">{{ $notification->created_at->diffForHumans() }}</p>
                    </div>
                </a>
            @empty
                <x-empty-state title="Tidak ada notifikasi" icon="heroicon-o-bell" />
            @endforelse
        </div>

        <div class="mt-4">{{ $notifications->links() }}</div>
    </div>
</x-dynamic-component>
