@php
    $isEdit = $journal->exists;
    $duration = old('duration_hours', $journal->duration_hours ?? 8);
    $initialAllocations = old('competencies', $allocations);
@endphp

<x-layouts.student :title="$isEdit ? 'Ubah Jurnal' : 'Isi Jurnal'" :heading="$isEdit ? 'Ubah Jurnal' : 'Isi Jurnal Harian'">
    <form method="POST" enctype="multipart/form-data"
          action="{{ $isEdit ? route('student.journals.update', $journal) : route('student.journals.store') }}"
          x-data="journalForm({ duration: @js((float) $duration), allocations: @js($initialAllocations), competencies: @js($competencies->map->only(['id', 'code', 'title'])) })"
          class="space-y-4">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        @if ($isEdit && $journal->status === \App\Enums\JournalStatus::Revision)
            <div class="rounded-xl bg-rose-50 px-4 py-3 text-[0.875rem] text-rose-900 ring-1 ring-rose-200">
                <p class="font-semibold">Catatan revisi dari mentor:</p>
                <p class="mt-1">“{{ $journal->mentor_feedback }}”</p>
            </div>
        @endif

        <div class="card space-y-4 p-4">
            @if ($isEdit)
                <div>
                    <p class="form-label">Tanggal kegiatan</p>
                    <p class="text-[0.9375rem] font-semibold text-ink">{{ $journal->date->translatedFormat('l, d F Y') }}</p>
                </div>
            @else
                <x-field label="Tanggal kegiatan" name="date" hint="Hanya tanggal dalam jendela H+{{ config('vokatia.journal_window_days') }} yang memiliki presensi valid." required>
                    <select id="date" name="date" class="form-input" required aria-describedby="date-hint">
                        @foreach ($window as $slot)
                            <option value="{{ $slot['date']->toDateString() }}" @selected(old('date', $journal->date?->toDateString()) === $slot['date']->toDateString())>
                                {{ $slot['date']->translatedFormat('l, d M Y') }} (sisa {{ $slot['hours_left'] }} jam)
                            </option>
                        @endforeach
                    </select>
                </x-field>
            @endif

            <x-field label="Judul kegiatan" name="title" required>
                <input id="title" name="title" type="text" value="{{ old('title', $journal->title) }}" required minlength="5" maxlength="150"
                       class="form-input" placeholder="Contoh: Membuat REST API modul inventaris">
            </x-field>

            <x-field label="Deskripsi kegiatan" name="description" hint="Jelaskan apa yang dikerjakan, alat yang dipakai, dan hasilnya (min. 30 karakter)." required>
                <textarea id="description" name="description" rows="5" required minlength="30" maxlength="3000" class="form-input" aria-describedby="description-hint">{{ old('description', $journal->description) }}</textarea>
            </x-field>

            <x-field label="Durasi kerja (jam)" name="duration_hours" required>
                <input id="duration_hours" name="duration_hours" type="number" step="0.5" min="0.5" max="{{ config('vokatia.journal_max_hours') }}"
                       x-model.number="duration" required class="form-input tabular-nums" inputmode="decimal">
            </x-field>
        </div>

        {{-- Pemetaan ke Capaian Pembelajaran --}}
        <div class="card p-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="card-title">Capaian Pembelajaran yang dikerjakan</h2>
                    <p class="text-[0.8125rem] text-ink-muted">Pilih 1 hingga 5 CP lalu bagi durasi kerja ke setiap CP.</p>
                </div>
                <button type="button" @click="distributeEvenly()" x-show="rows.length > 1" class="btn btn-ghost btn-sm shrink-0">Bagi rata</button>
            </div>

            <div class="mt-3 flex flex-wrap gap-2" role="group" aria-label="Daftar Capaian Pembelajaran">
                <template x-for="item in competencies" :key="item.id">
                    <button type="button" @click="toggle(item.id)" :aria-pressed="isSelected(item.id)"
                            :class="isSelected(item.id) ? 'bg-brand-600 text-white ring-brand-600' : 'bg-white text-ink ring-[#cfd6cd] hover:bg-surface-subtle'"
                            class="rounded-lg px-3 py-1.5 text-[0.8125rem] font-semibold ring-1 transition-[background-color,color,border-color] duration-150" :title="item.title" x-text="item.code"></button>
                </template>
            </div>

            <ul class="mt-4 divide-y divide-[#ecefe9] rounded-lg border border-[#e2e6e0]" x-show="rows.length">
                <template x-for="(row, index) in rows" :key="row.id">
                    <li class="flex items-center gap-3 px-3 py-2.5">
                        <input type="hidden" :name="`competencies[${index}][id]`" :value="row.id">
                        <div class="min-w-0 flex-1">
                            <p class="cp-code" x-text="competency(row.id)?.code"></p>
                            <p class="truncate text-[0.8125rem] text-ink-muted" x-text="competency(row.id)?.title"></p>
                        </div>
                        <label class="sr-only" :for="`hours-${row.id}`">Jam untuk CP</label>
                        <input type="number" step="0.5" min="0.5" :id="`hours-${row.id}`" :name="`competencies[${index}][hours]`" x-model.number="row.hours"
                               class="form-input w-20 text-right tabular-nums" inputmode="decimal">
                        <span class="text-[0.8125rem] text-ink-muted">jam</span>
                    </li>
                </template>
            </ul>

            <p class="mt-3 flex items-center gap-2 text-[0.8125rem] font-medium" :class="isBalanced ? 'text-emerald-700' : 'text-amber-700'" role="status">
                <span x-show="isBalanced">✓ Total alokasi sesuai durasi (<span x-text="total"></span> jam).</span>
                <span x-show="!isBalanced && rows.length">Teralokasi <span x-text="total"></span> dari <span x-text="duration"></span> jam (selisih <span x-text="remaining"></span> jam).</span>
                <span x-show="!rows.length">Belum ada CP yang dipilih.</span>
            </p>
            @error('competencies') <p class="form-error">{{ $message }}</p> @enderror
            @error('competencies.*.hours') <p class="form-error">{{ $message }}</p> @enderror
        </div>

        <div class="card p-4">
            <x-field label="Foto bukti kegiatan (opsional)" name="evidence" hint="JPG/PNG/WebP, otomatis dikompres sebelum diunggah.">
                <input id="evidence" name="evidence" type="file" accept="image/*" @change="onEvidenceSelected($event)" aria-describedby="evidence-hint"
                       class="block w-full text-[0.875rem] text-ink-muted file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-[0.8125rem] file:font-semibold file:text-brand-700">
            </x-field>
            <template x-if="evidencePreview">
                <div class="mt-3 flex items-center gap-3">
                    <img :src="evidencePreview" alt="Pratinjau foto bukti" class="size-20 rounded-lg object-cover">
                    <span class="text-[0.8125rem] text-ink-muted">Ukuran: <span x-text="evidenceInfo"></span></span>
                </div>
            </template>
            @if ($isEdit && $journal->evidenceUrl())
                <p class="mt-2 text-[0.8125rem] text-ink-muted">Biarkan kosong untuk mempertahankan foto sebelumnya.</p>
            @endif
        </div>

        <button type="submit" :disabled="!isBalanced" class="btn btn-primary w-full py-3">
            <x-heroicon-o-paper-airplane class="size-5" />
            {{ $isEdit ? 'Kirim ulang ke mentor' : 'Kirim jurnal' }}
        </button>
    </form>
</x-layouts.student>
