<x-layouts.dashboard title="Laporan">
    <x-page-header title="Pusat Laporan" description="Ekspor data PKL ke Excel (CSV) dan unduh rekap PDF per siswa." />

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="card p-6">
            <div class="flex items-start gap-4">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600"><x-heroicon-o-table-cells class="size-6" /></span>
                <div>
                    <h2 class="card-title">Rekap Seluruh Siswa (CSV)</h2>
                    <p class="muted mt-1">Satu baris per siswa: jumlah status presensi, jurnal disetujui, jam tervalidasi, dan Skor Kesehatan PKL.</p>
                    <a href="{{ route('admin.reports.recap') }}" class="btn btn-primary mt-4"><x-heroicon-o-arrow-down-tray class="size-5" /> Unduh rekap</a>
                </div>
            </div>
        </section>

        <section class="card p-6">
            <div class="flex items-start gap-4">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600"><x-heroicon-o-calendar-days class="size-6" /></span>
                <div class="flex-1">
                    <h2 class="card-title">Detail Presensi (CSV)</h2>
                    <p class="muted mt-1">Data di-stream baris per baris sehingga tetap ringan untuk rentang tanggal panjang.</p>
                    <form method="GET" action="{{ route('admin.reports.attendance') }}" class="mt-4 flex flex-wrap items-end gap-3">
                        <div>
                            <label for="from" class="form-label">Dari</label>
                            <input id="from" name="from" type="date" value="{{ $defaultFrom }}" required class="form-input">
                        </div>
                        <div>
                            <label for="to" class="form-label">Sampai</label>
                            <input id="to" name="to" type="date" value="{{ $defaultTo }}" required class="form-input">
                        </div>
                        <button class="btn btn-primary"><x-heroicon-o-arrow-down-tray class="size-5" /> Unduh</button>
                    </form>
                </div>
            </div>
        </section>
    </div>

    <section class="card mt-6">
        <div class="card-header"><h2 class="card-title">Rekap PDF & Sertifikat per Siswa</h2></div>
        <div class="table-wrapper" tabindex="0" role="region" aria-label="Daftar unduhan rekap per siswa">
            <table class="data-table">
                <thead><tr><th scope="col">Siswa</th><th scope="col">Perusahaan</th><th scope="col"><span class="sr-only">Unduhan</span></th></tr></thead>
                <tbody>
                    @foreach ($internships as $internship)
                        <tr>
                            <th scope="row" class="font-semibold text-slate-900">{{ $internship->student->name }}</th>
                            <td data-label="Perusahaan">{{ $internship->company->name }}</td>
                            <td>
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('reports.student', $internship) }}" class="btn btn-secondary btn-sm"><x-heroicon-o-document-text class="size-4" /> Rekap PDF</a>
                                    @if ($internship->assessed_at)
                                        <a href="{{ route('certificates.download', $internship) }}" class="btn btn-secondary btn-sm"><x-heroicon-o-trophy class="size-4" /> Sertifikat</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</x-layouts.dashboard>
