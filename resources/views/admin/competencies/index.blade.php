<x-layouts.dashboard title="Capaian Pembelajaran">
    <x-page-header title="Capaian Pembelajaran (CP)" description="Kompetensi per jurusan beserta target jam praktik industri." :create-route="route('admin.competencies.create')" create-label="Tambah CP">
        <form method="GET">
            <label for="department" class="sr-only">Filter jurusan</label>
            <select id="department" name="department" onchange="this.form.submit()" class="form-input w-full py-2 sm:w-64">
                <option value="">Semua jurusan</option>
                @foreach ($departments as $department)
                    <option value="{{ $department->id }}" @selected($departmentId === $department->id)>{{ $department->code }}: {{ $department->name }}</option>
                @endforeach
            </select>
        </form>
    </x-page-header>

    <div class="card">
        <div class="table-wrapper" tabindex="0" role="region" aria-label="Daftar Capaian Pembelajaran">
            <table class="data-table">
                <thead><tr><th scope="col">Kode</th><th scope="col">Capaian Pembelajaran</th><th scope="col">Jurusan</th><th scope="col">Target</th><th scope="col">Dipakai di Jurnal</th><th scope="col"><span class="sr-only">Aksi</span></th></tr></thead>
                <tbody>
                    @foreach ($competencies as $competency)
                        <tr>
                            <th scope="row" class="font-semibold whitespace-nowrap text-brand-700">{{ $competency->code }}</th>
                            <td data-label="CP"><p class="font-medium text-ink">{{ $competency->title }}</p><p class="line-clamp-1 text-[0.8125rem] text-ink-muted">{{ $competency->description }}</p></td>
                            <td data-label="Jurusan">{{ $competency->department->code }}</td>
                            <td data-label="Target" class="tabular-nums">{{ $competency->target_hours }} jam</td>
                            <td data-label="Dipakai" class="tabular-nums">{{ $competency->journals_count }}×</td>
                            <td>
                                <div class="flex justify-end gap-1">
                                    <a href="{{ route('admin.competencies.edit', $competency) }}" class="btn btn-ghost btn-sm">Ubah</a>
                                    <x-confirm-dialog :id="'delete-competency-'.$competency->id" title="Hapus CP?" :action="route('admin.competencies.destroy', $competency)"
                                                      :message="'CP '.$competency->code.' akan dihapus permanen.'" />
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3">{{ $competencies->links() }}</div>
    </div>
</x-layouts.dashboard>
