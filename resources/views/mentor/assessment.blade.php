<x-layouts.dashboard :title="'Penilaian Akhir: '.$internship->student->name">
    <div class="mx-auto max-w-3xl">
        <a href="{{ route('internships.show', $internship) }}" class="mb-3 inline-flex items-center gap-1 text-[0.875rem] font-medium text-ink-muted hover:text-ink">
            <x-heroicon-o-chevron-left class="size-4" /> Kembali ke detail siswa
        </a>
        <h1 class="page-title">Penilaian Akhir PKL</h1>
        <p class="muted mt-1">{{ $internship->student->name }} · {{ $internship->student->studentProfile->department->name }}. Capaian jam tervalidasi ditampilkan sebagai acuan objektif.</p>

        <form method="POST" action="{{ route('mentor.assessments.update', $internship) }}" class="mt-6 space-y-6">
            @csrf
            @method('PUT')

            <section class="card">
                <div class="card-header"><h2 class="card-title">Nilai per Capaian Pembelajaran (0 s.d. 100)</h2></div>
                <ul class="divide-y divide-[#ecefe9]">
                    @foreach ($progress as $row)
                        <li class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center">
                            <div class="min-w-0 flex-1">
                                <p class="text-[0.9375rem] font-semibold text-ink"><span class="cp-code">{{ $row->code }}</span> · {{ $row->title }}</p>
                                <div class="mt-2 flex items-center gap-2">
                                    <x-progress-bar :value="$row->percentage" :label="$row->code" />
                                    <span class="w-28 shrink-0 text-right text-[0.8125rem] text-ink-muted tabular-nums">{{ $row->achieved_hours }}/{{ $row->target_hours }} jam</span>
                                </div>
                            </div>
                            <label for="score-{{ $row->id }}" class="sr-only">Nilai {{ $row->code }}</label>
                            <input id="score-{{ $row->id }}" name="scores[{{ $row->id }}]" type="number" min="0" max="100" required inputmode="numeric"
                                   value="{{ old('scores.'.$row->id, $scores[$row->id] ?? '') }}" class="form-input w-24 text-center tabular-nums">
                        </li>
                    @endforeach
                </ul>
                @error('scores') <p class="form-error px-5 pb-4">{{ $message }}</p> @enderror
            </section>

            <section class="card space-y-4 p-5">
                <x-field label="Nilai sikap dan etos kerja (0 s.d. 100)" name="attitude_score" hint="Kedisiplinan, tanggung jawab, komunikasi, dan kerja sama tim." required>
                    <input id="attitude_score" name="attitude_score" type="number" min="0" max="100" required inputmode="numeric"
                           value="{{ old('attitude_score', $internship->attitude_score) }}" class="form-input w-32 tabular-nums" aria-describedby="attitude_score-hint">
                </x-field>
                <x-field label="Catatan akhir mentor" name="final_notes">
                    <textarea id="final_notes" name="final_notes" rows="3" maxlength="1000" class="form-input">{{ old('final_notes', $internship->final_notes) }}</textarea>
                </x-field>
                <p class="rounded-lg bg-surface-subtle px-3.5 py-2.5 text-[0.8125rem] text-ink-muted">Nilai akhir = 70% rata-rata nilai CP + 30% nilai sikap. Setelah disimpan, sertifikat kompetensi ber-QR verifikasi dapat diunduh.</p>
            </section>

            <button type="submit" class="btn btn-primary"><x-heroicon-o-check-badge class="size-5" /> Simpan penilaian</button>
        </form>
    </div>
</x-layouts.dashboard>
