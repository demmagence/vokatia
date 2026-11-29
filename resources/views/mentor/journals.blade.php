<x-layouts.dashboard title="Validasi Jurnal">
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="page-title">Validasi Jurnal Harian</h1>
            <p class="muted mt-1">Jam kerja dari jurnal yang disetujui otomatis menambah progres kompetensi siswa.</p>
        </div>
        <form method="GET" class="flex items-center gap-2">
            <label for="internship" class="sr-only">Filter siswa</label>
            <select id="internship" name="internship" onchange="this.form.submit()" class="form-input w-full py-2 sm:w-56">
                <option value="">Semua siswa</option>
                @foreach ($students as $student)
                    <option value="{{ $student->id }}" @selected($selected === $student->id)>{{ $student->student->name }}</option>
                @endforeach
            </select>
        </form>
    </div>

    {{-- Bulk-approve: semua checkbox terhubung ke satu form --}}
    <form method="POST" action="{{ route('mentor.journals.approve') }}" id="bulk-approve"
          x-data="{ selected: [], all: @js($journals->pluck('id')), toggleAll(e) { this.selected = e.target.checked ? [...this.all] : [] } }">
        @csrf

        <div class="card">
            <div class="card-header flex-wrap">
                <label class="flex items-center gap-2 text-[0.875rem] font-medium text-ink">
                    <input type="checkbox" @change="toggleAll($event)" :checked="selected.length && selected.length === all.length" class="size-4 rounded border-[#cfd6cd] text-brand-600">
                    Pilih semua (<span class="tabular-nums" x-text="selected.length"></span>/<span class="tabular-nums">{{ $journals->count() }}</span>)
                </label>
                <div class="flex flex-1 items-center justify-end gap-2">
                    <label for="feedback" class="sr-only">Catatan persetujuan (opsional)</label>
                    <input id="feedback" name="feedback" type="text" maxlength="500" placeholder="Catatan untuk siswa (opsional)" class="form-input max-w-xs py-2">
                    <button type="submit" :disabled="!selected.length" class="btn btn-primary">
                        <x-heroicon-o-check-badge class="size-5" /> Setujui terpilih
                    </button>
                </div>
            </div>

            <ul class="divide-y divide-[#ecefe9]">
                @forelse ($journals as $journal)
                    <li class="flex gap-4 px-5 py-4">
                        <input type="checkbox" name="journal_ids[]" value="{{ $journal->id }}" x-model.number="selected"
                               class="mt-1 size-4 shrink-0 rounded border-[#cfd6cd] text-brand-600" aria-label="Pilih jurnal {{ $journal->title }}">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                <p class="text-[0.9375rem] font-semibold text-ink">{{ $journal->title }}</p>
                                <span class="text-[0.8125rem] text-ink-muted tabular-nums">{{ $journal->internship->student->name }} · {{ $journal->date->translatedFormat('l, d M Y') }} · {{ $journal->duration_hours }} jam</span>
                            </div>
                            <p class="mt-1 text-[0.875rem] text-ink-muted">{{ $journal->description }}</p>
                            <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-[0.8125rem]">
                                <span class="text-ink-muted">
                                    @foreach ($journal->competencies as $competency)
                                        <span class="cp-code" title="{{ $competency->title }}">{{ $competency->code }}</span> ({{ (float) $competency->pivot->hours }}j)@if (! $loop->last) · @endif
                                    @endforeach
                                </span>
                                @if ($journal->evidenceUrl())
                                    <a href="{{ $journal->evidenceUrl() }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 font-medium text-brand-700 hover:underline"><x-heroicon-o-photo class="size-4" /> Lihat bukti</a>
                                @endif
                                @if ($journal->mentor_feedback)
                                    <span class="badge bg-rose-50 text-rose-700 ring-rose-200">Hasil revisi</span>
                                @endif
                            </div>
                        </div>
                        <button type="button" onclick="document.getElementById('revision-{{ $journal->id }}').showModal()" class="btn btn-ghost btn-sm shrink-0 self-start text-rose-600 hover:bg-rose-50">Revisi</button>
                    </li>
                @empty
                    <li><x-empty-state title="Tidak ada jurnal yang menunggu validasi" description="Semua jurnal siswa sudah divalidasi." icon="heroicon-o-check-circle" /></li>
                @endforelse
            </ul>
        </div>
    </form>

    {{-- Dialog revisi berada di luar form bulk agar tidak saling bersarang --}}
    @foreach ($journals as $journal)
        <dialog id="revision-{{ $journal->id }}" class="dialog" closedby="any" aria-labelledby="revision-title-{{ $journal->id }}">
            <form method="POST" action="{{ route('mentor.journals.revision', $journal) }}" class="p-6">
                @csrf
                <h2 id="revision-title-{{ $journal->id }}" class="font-display text-base font-semibold text-ink">Minta revisi jurnal</h2>
                <p class="mt-1 text-[0.875rem] text-ink-muted">{{ $journal->internship->student->name }}: {{ $journal->title }}</p>
                <label for="feedback-{{ $journal->id }}" class="form-label mt-4">Catatan revisi</label>
                <textarea id="feedback-{{ $journal->id }}" name="feedback" rows="3" required minlength="10" maxlength="500" class="form-input" placeholder="Jelaskan bagian yang perlu diperbaiki…"></textarea>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" onclick="this.closest('dialog').close()" class="btn btn-secondary" autofocus>Batal</button>
                    <button type="submit" class="btn btn-danger">Kirim revisi</button>
                </div>
            </form>
        </dialog>
    @endforeach

    <div class="mt-4">{{ $journals->links() }}</div>

    <section class="card mt-6">
        <div class="card-header"><h2 class="card-title">Riwayat Validasi Terakhir</h2></div>
        <ul class="divide-y divide-[#ecefe9]">
            @forelse ($history as $journal)
                <li class="flex items-center justify-between gap-3 px-5 py-3">
                    <div class="min-w-0">
                        <p class="truncate text-[0.875rem] font-medium text-ink">{{ $journal->title }}</p>
                        <p class="text-[0.8125rem] text-ink-muted">{{ $journal->internship->student->name }} · divalidasi {{ $journal->reviewed_at->diffForHumans() }}</p>
                    </div>
                    <x-status-badge :status="$journal->status" />
                </li>
            @empty
                <li><x-empty-state title="Belum ada riwayat validasi" /></li>
            @endforelse
        </ul>
    </section>
</x-layouts.dashboard>
