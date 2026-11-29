<x-layouts.dashboard title="Perusahaan Mitra">
    <x-page-header title="Perusahaan Mitra" description="Lokasi industri beserta parameter geofencing presensi." :create-route="route('admin.companies.create')" create-label="Tambah perusahaan">
        <form method="GET" class="relative">
            <label for="search" class="sr-only">Cari perusahaan</label>
            <x-heroicon-o-magnifying-glass class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-muted" />
            <input id="search" name="search" type="search" value="{{ $search }}" placeholder="Cari nama/kota…" class="form-input py-2 pl-9">
        </form>
    </x-page-header>

    <div class="card">
        <div class="table-wrapper" tabindex="0" role="region" aria-label="Daftar perusahaan mitra">
            <table class="data-table">
                <thead><tr><th scope="col">Perusahaan</th><th scope="col">Kota</th><th scope="col">Radius</th><th scope="col">Jam Kerja</th><th scope="col">Siswa Aktif</th><th scope="col">Mentor</th><th scope="col"><span class="sr-only">Aksi</span></th></tr></thead>
                <tbody>
                    @foreach ($companies as $company)
                        <tr>
                            <th scope="row" class="font-normal"><p class="font-semibold text-ink">{{ $company->name }}</p><p class="text-[0.8125rem] text-ink-muted">{{ $company->industry_sector }}</p></th>
                            <td data-label="Kota">{{ $company->city }}</td>
                            <td data-label="Radius" class="tabular-nums">{{ $company->radius_meters }} m</td>
                            <td data-label="Jam kerja" class="tabular-nums">{{ substr($company->work_start_time, 0, 5) }} s.d. {{ substr($company->work_end_time, 0, 5) }}</td>
                            <td data-label="Siswa aktif" class="tabular-nums">{{ $company->active_internships_count }}</td>
                            <td data-label="Mentor" class="tabular-nums">{{ $company->mentors_count }}</td>
                            <td>
                                <div class="flex justify-end gap-1">
                                    <a href="{{ route('admin.companies.edit', $company) }}" class="btn btn-ghost btn-sm">Ubah</a>
                                    <x-confirm-dialog :id="'delete-company-'.$company->id" title="Hapus perusahaan?" :action="route('admin.companies.destroy', $company)"
                                                      :message="$company->name.' akan dihapus permanen.'" />
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3">{{ $companies->links() }}</div>
    </div>
</x-layouts.dashboard>
