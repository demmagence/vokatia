<x-layouts.student title="Jurnal" heading="Jurnal Harian">
    @php $openSlots = $window->where('can_submit', true); @endphp

    @if ($openSlots->isNotEmpty())
        <a href="{{ route('student.journals.create') }}" class="btn btn-primary mb-4 w-full">
            <x-heroicon-o-plus class="size-5" /> Isi jurnal ({{ $openSlots->count() }} tanggal terbuka)
        </a>
    @endif

    <nav class="mb-4 overflow-x-auto pb-1" aria-label="Filter status jurnal">
        <div class="segmented">
            <a href="{{ route('student.journals.index') }}" @class(['segmented-item', 'segmented-item-active' => $status === null])>Semua</a>
            @foreach (\App\Enums\JournalStatus::cases() as $case)
                <a href="{{ route('student.journals.index', ['status' => $case->value]) }}" @class(['segmented-item', 'segmented-item-active' => $status === $case])>{{ $case->label() }}</a>
            @endforeach
        </div>
    </nav>

    <div class="space-y-3">
        @forelse ($journals as $journal)
            <a href="{{ route('student.journals.show', $journal) }}" class="card block p-4 transition-[border-color,background-color] duration-150 hover:border-brand-400">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[0.8125rem] text-ink-muted tabular-nums">{{ $journal->date->translatedFormat('l, d M Y') }} · {{ $journal->duration_hours }} jam</p>
                        <p class="mt-0.5 truncate text-[0.9375rem] font-semibold text-ink">{{ $journal->title }}</p>
                    </div>
                    <x-status-badge :status="$journal->status" />
                </div>
                @if ($journal->competencies->isNotEmpty())
                    <p class="mt-2 text-[0.8125rem] text-ink-muted">
                        @foreach ($journal->competencies as $competency)
                            <span class="cp-code">{{ $competency->code }}</span> ({{ (float) $competency->pivot->hours }}j)@if (! $loop->last) · @endif
                        @endforeach
                    </p>
                @endif
                @if ($journal->status === \App\Enums\JournalStatus::Revision && $journal->mentor_feedback)
                    <p class="mt-2 rounded-lg bg-rose-50 px-3 py-2 text-[0.8125rem] text-rose-800">“{{ $journal->mentor_feedback }}”</p>
                @endif
            </a>
        @empty
            <div class="card">
                <x-empty-state title="Belum ada jurnal" description="Jurnal yang Anda kirim akan muncul di sini." icon="heroicon-o-book-open" />
            </div>
        @endforelse
    </div>

    <div class="mt-4">{{ $journals->links('pagination::simple-tailwind') }}</div>
</x-layouts.student>
