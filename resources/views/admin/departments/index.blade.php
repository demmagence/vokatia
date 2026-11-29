<x-layouts.dashboard title="Jurusan">
    <x-page-header title="Jurusan" description="Program keahlian beserta jumlah Capaian Pembelajaran dan siswa." :create-route="route('admin.departments.create')" create-label="Tambah jurusan" />

    <div class="card">
        <div class="table-wrapper" tabindex="0" role="region" aria-label="Daftar jurusan">
            <table class="data-table">
                <thead><tr><th scope="col">Kode</th><th scope="col">Nama Jurusan</th><th scope="col">Jumlah CP</th><th scope="col">Total Target Jam</th><th scope="col">Siswa</th><th scope="col"><span class="sr-only">Aksi</span></th></tr></thead>
                <tbody>
                    @foreach ($departments as $department)
                        <tr>
                            <th scope="row" class="font-semibold text-brand-700">{{ $department->code }}</th>
                            <td data-label="Nama">{{ $department->name }}</td>
                            <td data-label="Jumlah CP" class="tabular-nums">{{ $department->competencies_count }}</td>
                            <td data-label="Target jam" class="tabular-nums">{{ (int) $department->competencies_sum_target_hours }} jam</td>
                            <td data-label="Siswa" class="tabular-nums">{{ $department->student_profiles_count }}</td>
                            <td>
                                <div class="flex justify-end gap-1">
                                    <a href="{{ route('admin.departments.edit', $department) }}" class="btn btn-ghost btn-sm">Ubah</a>
                                    <x-confirm-dialog :id="'delete-department-'.$department->id" title="Hapus jurusan?" :action="route('admin.departments.destroy', $department)"
                                                      :message="'Jurusan '.$department->name.' akan dihapus permanen beserta CP-nya.'" />
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.dashboard>
