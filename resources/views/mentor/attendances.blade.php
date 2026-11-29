<x-layouts.dashboard title="Verifikasi Dinas Luar">
    <div class="mb-6">
        <h1 class="page-title">Verifikasi Presensi Dinas Luar</h1>
        <p class="muted mt-1">Presensi di luar radius geofence wajib disertai alasan dan foto selfie. Penolakan akan mengubah status menjadi Alpa.</p>
    </div>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($pending as $attendance)
            <article class="card overflow-hidden">
                @if ($attendance->photoUrl())
                    <img src="{{ $attendance->photoUrl() }}" alt="Foto selfie {{ $attendance->internship->student->name }}" loading="lazy" class="aspect-video w-full object-cover">
                @endif
                <div class="p-4">
                    <div class="flex items-center gap-3">
                        <x-avatar :user="$attendance->internship->student" />
                        <div class="min-w-0">
                            <p class="truncate text-[0.9375rem] font-semibold text-ink">{{ $attendance->internship->student->name }}</p>
                            <p class="text-[0.8125rem] text-ink-muted tabular-nums">{{ $attendance->date->translatedFormat('l, d M Y') }} · {{ substr($attendance->check_in, 0, 5) }}</p>
                        </div>
                    </div>
                    <p class="mt-3 flex items-center gap-1.5 text-[0.8125rem] font-medium text-amber-700 tabular-nums">
                        <x-heroicon-o-map-pin class="size-4" /> {{ number_format($attendance->distance_in_meters, 0, ',', '.') }} m dari {{ $attendance->internship->company->name }}
                    </p>
                    <p class="mt-2 rounded-lg bg-surface-subtle px-3 py-2 text-[0.875rem] text-ink">“{{ $attendance->notes }}”</p>

                    <div class="mt-4 grid grid-cols-2 gap-2">
                        <form method="POST" action="{{ route('mentor.attendances.verify', $attendance) }}">
                            @csrf
                            <input type="hidden" name="decision" value="approve">
                            <button class="btn btn-primary w-full btn-sm"><x-heroicon-o-check class="size-4" /> Setujui</button>
                        </form>
                        <button type="button" onclick="document.getElementById('reject-{{ $attendance->id }}').showModal()" class="btn btn-secondary btn-sm text-rose-600">Tolak</button>
                    </div>
                </div>

                <dialog id="reject-{{ $attendance->id }}" class="dialog" closedby="any" aria-labelledby="reject-title-{{ $attendance->id }}">
                    <form method="POST" action="{{ route('mentor.attendances.verify', $attendance) }}" class="p-6">
                        @csrf
                        <input type="hidden" name="decision" value="reject">
                        <h2 id="reject-title-{{ $attendance->id }}" class="font-display text-base font-semibold text-ink">Tolak presensi dinas luar?</h2>
                        <p class="mt-1 text-[0.875rem] text-ink-muted">Presensi {{ $attendance->internship->student->name }} akan dicatat sebagai Alpa.</p>
                        <label for="note-{{ $attendance->id }}" class="form-label mt-4">Alasan penolakan</label>
                        <textarea id="note-{{ $attendance->id }}" name="note" rows="2" required maxlength="300" class="form-input"></textarea>
                        <div class="mt-5 flex justify-end gap-2">
                            <button type="button" onclick="this.closest('dialog').close()" class="btn btn-secondary" autofocus>Batal</button>
                            <button type="submit" class="btn btn-danger">Tolak</button>
                        </div>
                    </form>
                </dialog>
            </article>
        @empty
            <div class="card md:col-span-2 xl:col-span-3">
                <x-empty-state title="Tidak ada presensi dinas luar yang menunggu" icon="heroicon-o-check-circle" />
            </div>
        @endforelse
    </div>

    <section class="card mt-6">
        <div class="card-header"><h2 class="card-title">Riwayat Verifikasi</h2></div>
        <div class="table-wrapper" tabindex="0" role="region" aria-label="Riwayat verifikasi dinas luar">
            <table class="data-table">
                <thead><tr><th scope="col">Siswa</th><th scope="col">Tanggal</th><th scope="col">Jarak</th><th scope="col">Hasil</th></tr></thead>
                <tbody>
                    @forelse ($history as $attendance)
                        <tr>
                            <th scope="row" class="font-medium">{{ $attendance->internship->student->name }}</th>
                            <td data-label="Tanggal">{{ $attendance->date->translatedFormat('d M Y') }}</td>
                            <td data-label="Jarak" class="tabular-nums">{{ $attendance->distance_in_meters }} m</td>
                            <td data-label="Hasil"><x-status-badge :status="$attendance->status" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><x-empty-state title="Belum ada riwayat" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-layouts.dashboard>
