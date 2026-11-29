<x-layouts.student title="Detail Jurnal" heading="Detail Jurnal">
    <a href="{{ route('student.journals.index') }}" class="mb-3 inline-flex items-center gap-1 text-sm font-medium text-slate-600 hover:text-slate-900">
        <x-heroicon-o-chevron-left class="size-4" /> Kembali
    </a>

    <article class="card p-4">
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="text-xs text-slate-500">{{ $journal->date->translatedFormat('l, d F Y') }}</p>
                <h1 class="mt-0.5 text-base font-semibold text-slate-900">{{ $journal->title }}</h1>
            </div>
            <x-status-badge :status="$journal->status" />
        </div>

        <p class="mt-3 text-sm leading-relaxed whitespace-pre-line text-slate-700">{{ $journal->description }}</p>

        <dl class="mt-4 grid grid-cols-2 gap-3 text-xs">
            <div class="rounded-xl bg-slate-50 p-3">
                <dt class="text-slate-500">Durasi</dt>
                <dd class="mt-0.5 text-sm font-semibold text-slate-900">{{ $journal->duration_hours }} jam</dd>
            </div>
            <div class="rounded-xl bg-slate-50 p-3">
                <dt class="text-slate-500">Dikirim</dt>
                <dd class="mt-0.5 text-sm font-semibold text-slate-900">{{ $journal->submitted_at->translatedFormat('d M Y, H:i') }}</dd>
            </div>
        </dl>

        <h2 class="mt-4 text-xs font-semibold tracking-wide text-slate-500 uppercase">Pemetaan Capaian Pembelajaran</h2>
        <ul class="mt-2 space-y-2">
            @foreach ($journal->competencies as $competency)
                <li class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 px-3 py-2">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-brand-700">{{ $competency->code }}</p>
                        <p class="truncate text-xs text-slate-600">{{ $competency->title }}</p>
                    </div>
                    <span class="text-sm font-semibold text-slate-900 tabular-nums">{{ (float) $competency->pivot->hours }} jam</span>
                </li>
            @endforeach
        </ul>

        @if ($journal->evidenceUrl())
            <h2 class="mt-4 text-xs font-semibold tracking-wide text-slate-500 uppercase">Foto bukti</h2>
            <img src="{{ $journal->evidenceUrl() }}" alt="Foto bukti kegiatan {{ $journal->title }}" loading="lazy" class="mt-2 w-full rounded-xl object-cover">
        @endif
    </article>

    @if ($journal->mentor_feedback || $journal->reviewer)
        <section @class(['card mt-4 p-4', 'ring-1 ring-rose-200' => $journal->status === \App\Enums\JournalStatus::Revision])>
            <h2 class="card-title">Umpan balik mentor</h2>
            @if ($journal->mentor_feedback)
                <p class="mt-2 text-sm text-slate-700">“{{ $journal->mentor_feedback }}”</p>
            @endif
            @if ($journal->reviewer)
                <p class="mt-2 text-xs text-slate-500">{{ $journal->reviewer->name }} · {{ $journal->reviewed_at?->translatedFormat('d M Y, H:i') }}</p>
            @endif
        </section>
    @endif

    @if ($canEdit)
        <a href="{{ route('student.journals.edit', $journal) }}" class="btn btn-primary mt-4 w-full">
            <x-heroicon-o-pencil-square class="size-5" />
            {{ $journal->status === \App\Enums\JournalStatus::Revision ? 'Perbaiki jurnal' : 'Ubah jurnal' }}
        </a>
        @if ($revisionDeadline && $journal->status === \App\Enums\JournalStatus::Revision)
            <p class="mt-2 text-center text-xs text-rose-600">Batas revisi: {{ $revisionDeadline->translatedFormat('l, d M Y H:i') }}</p>
        @endif
    @elseif ($journal->status !== \App\Enums\JournalStatus::Approved)
        <p class="mt-4 flex items-center justify-center gap-2 text-xs text-slate-500"><x-heroicon-o-lock-closed class="size-4" /> Jurnal terkunci (melewati batas waktu).</p>
    @endif
</x-layouts.student>
