<x-layouts.dashboard :title="$competency->exists ? 'Ubah CP' : 'Tambah CP'">
    <div class="mx-auto max-w-xl">
        <h1 class="page-title mb-6">{{ $competency->exists ? 'Ubah Capaian Pembelajaran' : 'Tambah Capaian Pembelajaran' }}</h1>
        <form method="POST" action="{{ $competency->exists ? route('admin.competencies.update', $competency) : route('admin.competencies.store') }}" class="card space-y-4 p-6">
            @csrf
            @if ($competency->exists) @method('PUT') @endif

            <x-field label="Jurusan" name="department_id" required>
                <select id="department_id" name="department_id" required class="form-input">
                    <option value="">Pilih jurusan</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected((int) old('department_id', $competency->department_id) === $department->id)>{{ $department->code }}: {{ $department->name }}</option>
                    @endforeach
                </select>
            </x-field>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field label="Kode CP" name="code" hint="Contoh: PPLG-09" required>
                    <input id="code" name="code" value="{{ old('code', $competency->code) }}" required maxlength="20" class="form-input" aria-describedby="code-hint">
                </x-field>
                <x-field label="Target jam" name="target_hours" hint="Jam praktik minimal selama PKL" required>
                    <input id="target_hours" name="target_hours" type="number" min="1" max="1000" value="{{ old('target_hours', $competency->target_hours) }}" required class="form-input tabular-nums" aria-describedby="target_hours-hint">
                </x-field>
            </div>
            <x-field label="Judul CP" name="title" required>
                <input id="title" name="title" value="{{ old('title', $competency->title) }}" required maxlength="255" class="form-input">
            </x-field>
            <x-field label="Deskripsi" name="description">
                <textarea id="description" name="description" rows="3" maxlength="1000" class="form-input">{{ old('description', $competency->description) }}</textarea>
            </x-field>

            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('admin.competencies.index') }}" class="btn btn-secondary">Batal</a>
                <button class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</x-layouts.dashboard>
