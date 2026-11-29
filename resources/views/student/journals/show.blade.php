<x-layouts.student title="Detail Jurnal" heading="Detail Jurnal">
    <a href="{{ route('student.journals.index') }}" class="mb-3 inline-flex items-center gap-1 text-[0.875rem] font-medium text-ink-muted hover:text-ink">
        <x-heroicon-o-chevron-left class="size-4" /> Kembali
    </a>

    <article class="card p-4">
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="text-[0.8125rem] text-ink-muted">{{ $journal->date->translatedFormat('l, d F Y') }}</p>
                <h1 class="font-display mt-0.5 text-lg font-bold text-ink">{{ $journal->title }}</h1>
            </div>
            <x-status-badge :status="$journal->status" />
        </div>

        <p class="mt-3 text-[0.9375rem] leading-relaxed whitespace-pre-line text-ink">{{ $journal->description }}</p>

        <dl class="mt-4 grid grid-cols-2 divide-x divide-[#ecefe9] border-y border-[#ecefe9] py-3 text-[0.8125rem]">
            <div class="pr-3">
                <dt class="text-ink-muted">Durasi kerja</dt>
                <dd class="mt-0.5 text-[0.9375rem] font-semibold text-ink tabular-nums">{{ $journal->duration_hours }} jam</dd>
            </div>
            <div class="pl-3">
                <dt class="text-ink-muted">Dikirim</dt>
                <dd class="mt-0.5 text-[0.9375rem] font-semibold text-ink tabular-nums">{{ $journal->submitted_at->translatedFormat('d M Y, H:i') }}</dd>
            </div>
        </dl>

        <h2 class="mt-4 text-[0.875rem] font-semibold text-ink">Pemetaan Capaian Pembelajaran</h2>
        <ul class="mt-2 divide-y divide-[#ecefe9]">
            @foreach ($journal->competencies as $competency)
                <li class="flex items-center justify-between gap-3 py-2.5">
                    <div class="min-w-0">
                        <p class="cp-code">{{ $competency->code }}</p>
                        <p class="truncate text-[0.8125rem] text-ink-muted">{{ $competency->title }}</p>
                    </div>
                    <span class="text-[0.875rem] font-semibold text-ink tabular-nums">{{ (float) $competency->pivot->hours }} jam</span>
                </li>
            @endforeach
        </ul>

        @if ($journal->evidenceUrl())
            <h2 class="mt-4 text-[0.875rem] font-semibold text-ink">Foto bukti kegiatan</h2>
            <img src="{{ $journal->evidenceUrl() }}" alt="Foto bukti kegiatan {{ $journal->title }}" loading="lazy" class="mt-2 w-full rounded-lg object-cover">
        @endif
    </article>

    @if ($journal->mentor_feedback || $journal->reviewer)
        <section @class(['card mt-4 p-4', 'border-rose-300' => $journal->status === \App\Enums\JournalStatus::Revision])>
            <h2 class="card-title">Umpan balik mentor</h2>
            @if ($journal->mentor_feedback)
                <p class="mt-2 text-[0.9375rem] text-ink">“{{ $journal->mentor_feedback }}”</p>
            @endif
            @if ($journal->reviewer)
                <p class="mt-2 text-[0.8125rem] text-ink-muted">{{ $journal->reviewer->name }} · {{ $journal->reviewed_at?->translatedFormat('d M Y, H:i') }}</p>
            @endif
        </section>
    @endif

    @if ($canEdit)
        <a href="{{ route('student.journals.edit', $journal) }}" class="btn btn-primary mt-4 w-full">
            <x-heroicon-o-pencil-square class="size-5" />
            {{ $journal->status === \App\Enums\JournalStatus::Revision ? 'Perbaiki jurnal' : 'Ubah jurnal' }}
        </a>
        @if ($revisionDeadline && $journal->status === \App\Enums\JournalStatus::Revision)
            <p class="mt-2 text-center text-[0.8125rem] text-rose-600">Batas revisi: {{ $revisionDeadline->translatedFormat('l, d M Y H:i') }}</p>
        @endif
    @elseif ($journal->status !== \App\Enums\JournalStatus::Approved)
        <p class="mt-4 flex items-center justify-center gap-2 text-[0.8125rem] text-ink-muted"><x-heroicon-o-lock-closed class="size-4" /> Jurnal terkunci (melewati batas waktu).</p>
    @endif
</x-layouts.student>
