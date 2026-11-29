<x-layouts.guest title="Verifikasi Sertifikat">
    <main class="flex min-h-dvh items-center justify-center px-4 py-10">
        <div class="card w-full max-w-md overflow-hidden">
            @if ($internship)
                <div class="bg-forest px-6 py-6 text-center text-white">
                    <x-heroicon-s-check-badge class="mx-auto size-14 text-brand-300" />
                    <h1 class="font-display mt-2 text-lg font-bold">Sertifikat Terverifikasi</h1>
                    <p class="text-[0.875rem] text-[#b8ccc8]">Diterbitkan resmi oleh {{ $schoolName }}</p>
                </div>
                <dl class="space-y-3 p-6 text-[0.875rem]">
                    <div class="flex justify-between gap-4"><dt class="text-ink-muted">Nama siswa</dt><dd class="text-right font-semibold text-ink">{{ $internship->student->name }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-ink-muted">Jurusan</dt><dd class="text-right font-medium text-ink">{{ $internship->student->studentProfile->department->name }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-ink-muted">Tempat PKL</dt><dd class="text-right font-medium text-ink">{{ $internship->company->name }}, {{ $internship->company->city }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-ink-muted">Periode</dt><dd class="text-right font-medium text-ink tabular-nums">{{ $internship->start_date->translatedFormat('d M Y') }} s.d. {{ $internship->end_date->translatedFormat('d M Y') }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-ink-muted">Mentor industri</dt><dd class="text-right font-medium text-ink">{{ $internship->mentor->name }}</dd></div>
                    @if ($summary)
                        <div class="flex justify-between gap-4"><dt class="text-ink-muted">Predikat</dt><dd class="text-right font-semibold text-brand-700 tabular-nums">{{ $summary['predicate'] }} ({{ $summary['final'] }})</dd></div>
                    @endif
                    <div class="border-t border-[#ecefe9] pt-3 text-center text-[0.8125rem] text-ink-muted">Kode: {{ $internship->certificate_code }}</div>
                </dl>
            @else
                <div class="p-8 text-center">
                    <x-heroicon-o-x-circle class="mx-auto size-14 text-rose-500" />
                    <h1 class="font-display mt-2 text-lg font-bold text-ink">Sertifikat Tidak Ditemukan</h1>
                    <p class="mt-1 text-[0.875rem] text-ink-muted">Kode sertifikat tidak valid atau belum diterbitkan. Hubungi {{ $schoolName }} untuk konfirmasi.</p>
                </div>
            @endif
        </div>
    </main>
</x-layouts.guest>
