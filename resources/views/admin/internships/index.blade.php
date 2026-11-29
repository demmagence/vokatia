<x-layouts.dashboard title="Penempatan PKL">
    <x-page-header title="Penempatan PKL" description="Siswa, perusahaan, guru pembimbing, mentor industri, dan periode PKL." :create-route="route('admin.internships.create')" create-label="Buat penempatan">
        <form method="GET" class="relative">
            @if ($status) <input type="hidden" name="status" value="{{ $status->value }}"> @endif
            <label for="search" class="sr-only">Cari siswa</label>
            <x-heroicon-o-magnifying-glass class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-muted" />
            <input id="search" name="search" type="search" value="{{ $search }}" placeholder="Cari nama siswa…" class="form-input py-2 pl-9">
        </form>
    </x-page-header>

    <nav class="mb-4" aria-label="Filter status penempatan">
        <div class="segmented">
            <a href="{{ route('admin.internships.index') }}" @class(['segmented-item', 'segmented-item-active' => $status === null])>Semua</a>
            @foreach (\App\Enums\InternshipStatus::cases() as $case)
                <a href="{{ route('admin.internships.index', ['status' => $case->value]) }}" @class(['segmented-item', 'segmented-item-active' => $status === $case])>{{ $case->label() }}</a>
            @endforeach
        </div>
    </nav>

    <div class="card">
        <div class="table-wrapper" tabindex="0" role="region" aria-label="Daftar penempatan PKL">
            <table class="data-table">
                <thead><tr><th scope="col">Siswa</th><th scope="col">Perusahaan</th><th scope="col">Guru dan Mentor</th><th scope="col">Periode</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Aksi</span></th></tr></thead>
                <tbody>
                    @foreach ($internships as $internship)
                        <tr>
                            <th scope="row" class="font-normal">
                                <p class="font-semibold text-ink">{{ $internship->student->name }}</p>
                                <p class="text-[0.8125rem] text-ink-muted">{{ $internship->student->studentProfile?->class_name }} · {{ $internship->student->studentProfile?->department?->code }}</p>
                            </th>
                            <td data-label="Perusahaan">{{ $internship->company->name }}</td>
                            <td data-label="Guru / Mentor"><p>{{ $internship->teacher->name }}</p><p class="text-[0.8125rem] text-ink-muted">{{ $internship->mentor->name }}</p></td>
                            <td data-label="Periode" class="whitespace-nowrap tabular-nums">{{ $internship->start_date->translatedFormat('d M') }} s.d. {{ $internship->end_date->translatedFormat('d M Y') }}</td>
                            <td data-label="Status"><x-status-badge :status="$internship->status" /></td>
                            <td>
                                <div class="flex justify-end gap-1">
                                    <a href="{{ route('internships.show', $internship) }}" class="btn btn-ghost btn-sm">Detail</a>
                                    <a href="{{ route('admin.internships.edit', $internship) }}" class="btn btn-ghost btn-sm">Ubah</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3">{{ $internships->links() }}</div>
    </div>
</x-layouts.dashboard>
