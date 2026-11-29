<x-layouts.dashboard :title="$department->exists ? 'Ubah Jurusan' : 'Tambah Jurusan'">
    <div class="mx-auto max-w-xl">
        <h1 class="page-title mb-6">{{ $department->exists ? 'Ubah Jurusan' : 'Tambah Jurusan' }}</h1>
        <form method="POST" action="{{ $department->exists ? route('admin.departments.update', $department) : route('admin.departments.store') }}" class="card space-y-4 p-6">
            @csrf
            @if ($department->exists) @method('PUT') @endif

            <x-field label="Kode jurusan" name="code" hint="Contoh: PPLG, TJKT, AKL" required>
                <input id="code" name="code" value="{{ old('code', $department->code) }}" required maxlength="10" class="form-input uppercase" aria-describedby="code-hint">
            </x-field>
            <x-field label="Nama jurusan" name="name" required>
                <input id="name" name="name" value="{{ old('name', $department->name) }}" required maxlength="255" class="form-input">
            </x-field>

            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('admin.departments.index') }}" class="btn btn-secondary">Batal</a>
                <button class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</x-layouts.dashboard>
