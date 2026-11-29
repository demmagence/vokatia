<x-layouts.student title="Jurnal" heading="Jurnal Harian">
    @php $openSlots = $window->where('can_submit', true); @endphp

    @if ($openSlots->isNotEmpty())
        <a href="{{ route('student.journals.create') }}" class="btn btn-primary mb-4 w-full">
            <x-heroicon-o-plus class="size-5" /> Isi jurnal ({{ $openSlots->count() }} tanggal terbuka)
        </a>
    @endif

    <nav class="-mx-4 mb-4 flex gap-2 overflow-x-auto px-4 pb-1" aria-label="Filter status jurnal">
        <a href="{{ route('student.journals.index') }}" @class(['tab', 'tab-active' => $status === null])>Semua</a>
        @foreach (\App\Enums\JournalStatus::cases() as $case)
            <a href="{{ route('student.journals.index', ['status' => $case->value]) }}" @class(['tab', 'tab-active' => $status === $case])>{{ $case->label() }}</a>
        @endforeach
    </nav>

    <div class="space-y-3">
        @forelse ($journals as $journal)
            <a href="{{ route('student.journals.show', $journal) }}" class="card block p-4 transition hover:shadow-md">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs text-slate-500">{{ $journal->date->translatedFormat('l, d M Y') }} · {{ $journal->duration_hours }} jam</p>
                        <p class="mt-0.5 truncate text-sm font-semibold text-slate-900">{{ $journal->title }}</p>
                    </div>
                    <x-status-badge :status="$journal->status" />
                </div>
                <div class="mt-2 flex flex-wrap gap-1.5">
                    @foreach ($journal->competencies as $competency)
                        <span class="badge bg-brand-50 text-brand-700 ring-brand-200">{{ $competency->code }} · {{ (float) $competency->pivot->hours }}j</span>
                    @endforeach
                </div>
                @if ($journal->status === \App\Enums\JournalStatus::Revision && $journal->mentor_feedback)
                    <p class="mt-2 rounded-lg bg-rose-50 px-3 py-2 text-xs text-rose-700">“{{ $journal->mentor_feedback }}”</p>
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
