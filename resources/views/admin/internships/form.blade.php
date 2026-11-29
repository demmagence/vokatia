@php $isEdit = $internship->exists; @endphp

<x-layouts.dashboard :title="$isEdit ? 'Ubah Penempatan' : 'Buat Penempatan'">
    <div class="mx-auto max-w-2xl">
        <h1 class="page-title mb-6">{{ $isEdit ? 'Ubah Penempatan PKL' : 'Buat Penempatan PKL' }}</h1>

        {{-- Dropdown mentor otomatis difilter sesuai perusahaan yang dipilih (Alpine.js). --}}
        <form method="POST" action="{{ $isEdit ? route('admin.internships.update', $internship) : route('admin.internships.store') }}"
              x-data="{ company: @js((string) old('company_id', $internship->company_id)), mentors: @js($mentors->map->only(['id', 'name', 'company_id'])->values()) }"
              class="card space-y-4 p-6">
            @csrf
            @if ($isEdit) @method('PUT') @endif

            <x-field label="Siswa" name="student_id" required>
                <select id="student_id" name="student_id" required class="form-input">
                    <option value="">Pilih siswa</option>
                    @foreach ($students as $student)
                        <option value="{{ $student->id }}" @selected((int) old('student_id', $internship->student_id) === $student->id)>{{ $student->name }}</option>
                    @endforeach
                </select>
            </x-field>

            <x-field label="Perusahaan" name="company_id" required>
                <select id="company_id" name="company_id" x-model="company" required class="form-input">
                    <option value="">Pilih perusahaan</option>
                    @foreach ($companies as $company)
                        <option value="{{ $company->id }}">{{ $company->name }}</option>
                    @endforeach
                </select>
            </x-field>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-field label="Guru pembimbing" name="teacher_id" required>
                    <select id="teacher_id" name="teacher_id" required class="form-input">
                        <option value="">Pilih guru</option>
                        @foreach ($teachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected((int) old('teacher_id', $internship->teacher_id) === $teacher->id)>{{ $teacher->name }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field label="Mentor industri" name="mentor_id" hint="Hanya mentor dari perusahaan terpilih." required>
                    <select id="mentor_id" name="mentor_id" required class="form-input" aria-describedby="mentor_id-hint">
                        <option value="">Pilih mentor</option>
                        <template x-for="mentor in mentors.filter(m => String(m.company_id) === company)" :key="mentor.id">
                            <option :value="mentor.id" x-text="mentor.name" :selected="mentor.id === {{ (int) old('mentor_id', $internship->mentor_id) }}"></option>
                        </template>
                    </select>
                </x-field>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <x-field label="Tanggal mulai" name="start_date" required>
                    <input id="start_date" name="start_date" type="date" value="{{ old('start_date', $internship->start_date?->toDateString()) }}" required class="form-input">
                </x-field>
                <x-field label="Tanggal selesai" name="end_date" required>
                    <input id="end_date" name="end_date" type="date" value="{{ old('end_date', $internship->end_date?->toDateString()) }}" required class="form-input">
                </x-field>
                <x-field label="Status" name="status" required>
                    <select id="status" name="status" required class="form-input">
                        @foreach (\App\Enums\InternshipStatus::cases() as $case)
                            <option value="{{ $case->value }}" @selected(old('status', $internship->status?->value) === $case->value)>{{ $case->label() }}</option>
                        @endforeach
                    </select>
                </x-field>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('admin.internships.index') }}" class="btn btn-secondary">Batal</a>
                <button class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</x-layouts.dashboard>
