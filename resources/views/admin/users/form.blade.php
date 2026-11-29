@php
    use App\Enums\UserRole;

    $isEdit = $user->exists;
    $currentRole = old('role', $user->role?->value ?? UserRole::Student->value);
    $profile = $user->studentProfile;
@endphp

<x-layouts.dashboard :title="$isEdit ? 'Ubah Pengguna' : 'Tambah Pengguna'">
    <div class="mx-auto max-w-2xl">
        <h1 class="page-title mb-6">{{ $isEdit ? 'Ubah Akun '.$user->name : 'Tambah Pengguna' }}</h1>

        <form method="POST" action="{{ $isEdit ? route('admin.users.update', $user) : route('admin.users.store') }}"
              x-data="{ role: @js($currentRole) }" class="card space-y-4 p-6">
            @csrf
            @if ($isEdit) @method('PUT') @endif

            @if ($isEdit)
                <div><p class="form-label">Peran</p><x-status-badge :status="$user->role" /><p class="form-hint mt-1">Peran tidak dapat diubah agar riwayat data tetap konsisten.</p></div>
            @else
                <x-field label="Peran" name="role" required>
                    <select id="role" name="role" x-model="role" required class="form-input">
                        @foreach (UserRole::cases() as $case)
                            <option value="{{ $case->value }}">{{ $case->label() }}</option>
                        @endforeach
                    </select>
                </x-field>
            @endif

            <div class="grid gap-4 sm:grid-cols-2">
                <x-field label="Nama lengkap" name="name" required>
                    <input id="name" name="name" value="{{ old('name', $user->name) }}" required class="form-input" autocomplete="off">
                </x-field>
                <x-field label="Email" name="email" required>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required class="form-input" autocomplete="off">
                </x-field>
                <x-field label="Kata sandi" name="password" :hint="$isEdit ? 'Kosongkan bila tidak diubah.' : 'Min. 8 karakter, huruf dan angka.'" :required="! $isEdit">
                    <input id="password" name="password" type="password" @if (! $isEdit) required @endif minlength="8" class="form-input" autocomplete="new-password" aria-describedby="password-hint">
                </x-field>
                <x-field label="Nomor telepon" name="phone">
                    <input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" class="form-input">
                </x-field>
            </div>

            {{-- Field khusus per peran --}}
            <template x-if="role === 'teacher'">
                <x-field label="NIP" name="nip" required>
                    <input id="nip" name="nip" value="{{ old('nip', $user->nip) }}" required class="form-input tabular-nums">
                </x-field>
            </template>

            <template x-if="role === 'mentor'">
                <x-field label="Perusahaan" name="company_id" required>
                    <select id="company_id" name="company_id" required class="form-input">
                        <option value="">Pilih perusahaan</option>
                        @foreach ($companies as $company)
                            <option value="{{ $company->id }}" @selected((int) old('company_id', $user->company_id) === $company->id)>{{ $company->name }}</option>
                        @endforeach
                    </select>
                </x-field>
            </template>

            <template x-if="role === 'student'">
                <div class="grid gap-4 sm:grid-cols-3">
                    <x-field label="NIS" name="nis" required>
                        <input id="nis" name="nis" value="{{ old('nis', $profile?->nis) }}" required class="form-input tabular-nums">
                    </x-field>
                    <x-field label="Kelas" name="class_name" required>
                        <input id="class_name" name="class_name" value="{{ old('class_name', $profile?->class_name) }}" required class="form-input" placeholder="XII PPLG 1">
                    </x-field>
                    <x-field label="Jurusan" name="department_id" required>
                        <select id="department_id" name="department_id" required class="form-input">
                            <option value="">Pilih</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department->id }}" @selected((int) old('department_id', $profile?->department_id) === $department->id)>{{ $department->code }}</option>
                            @endforeach
                        </select>
                    </x-field>
                </div>
            </template>

            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Batal</a>
                <button class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</x-layouts.dashboard>
