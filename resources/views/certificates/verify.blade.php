<x-layouts.guest title="Verifikasi Sertifikat">
    <main class="flex min-h-dvh items-center justify-center px-4 py-10">
        <div class="card w-full max-w-md overflow-hidden">
            @if ($internship)
                <div class="bg-gradient-to-br from-brand-600 to-brand-700 px-6 py-6 text-center text-white">
                    <x-heroicon-s-check-badge class="mx-auto size-14" />
                    <h1 class="mt-2 text-lg font-bold">Sertifikat Terverifikasi</h1>
                    <p class="text-sm text-brand-100">Diterbitkan resmi oleh {{ $schoolName }}</p>
                </div>
                <dl class="space-y-3 p-6 text-sm">
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Nama siswa</dt><dd class="text-right font-semibold">{{ $internship->student->name }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Jurusan</dt><dd class="text-right font-medium">{{ $internship->student->studentProfile->department->name }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Tempat PKL</dt><dd class="text-right font-medium">{{ $internship->company->name }}, {{ $internship->company->city }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Periode</dt><dd class="text-right font-medium">{{ $internship->start_date->translatedFormat('d M Y') }} – {{ $internship->end_date->translatedFormat('d M Y') }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Mentor industri</dt><dd class="text-right font-medium">{{ $internship->mentor->name }}</dd></div>
                    @if ($summary)
                        <div class="flex justify-between gap-4"><dt class="text-slate-500">Predikat</dt><dd class="text-right font-semibold text-brand-700">{{ $summary['predicate'] }} ({{ $summary['final'] }})</dd></div>
                    @endif
                    <div class="border-t border-slate-100 pt-3 text-center text-xs text-slate-400">Kode: <code>{{ $internship->certificate_code }}</code></div>
                </dl>
            @else
                <div class="p-8 text-center">
                    <x-heroicon-o-x-circle class="mx-auto size-14 text-rose-500" />
                    <h1 class="mt-2 text-lg font-bold text-slate-900">Sertifikat Tidak Ditemukan</h1>
                    <p class="mt-1 text-sm text-slate-500">Kode sertifikat tidak valid atau belum diterbitkan. Hubungi {{ $schoolName }} untuk konfirmasi.</p>
                </div>
            @endif
        </div>
    </main>
</x-layouts.guest>
