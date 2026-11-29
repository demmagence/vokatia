<x-layouts.dashboard title="Pengguna">
    <x-page-header title="Manajemen Pengguna" description="Akun Admin, Guru Pembimbing, Mentor Industri, dan Siswa PKL." :create-route="route('admin.users.create', ['role' => $role?->value])" create-label="Tambah pengguna">
        <form method="GET" class="relative">
            @if ($role) <input type="hidden" name="role" value="{{ $role->value }}"> @endif
            <label for="search" class="sr-only">Cari pengguna</label>
            <x-heroicon-o-magnifying-glass class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-muted" />
            <input id="search" name="search" type="search" value="{{ $search }}" placeholder="Cari nama/email…" class="form-input py-2 pl-9">
        </form>
    </x-page-header>

    <nav class="mb-4" aria-label="Filter peran">
        <div class="segmented">
            <a href="{{ route('admin.users.index') }}" @class(['segmented-item', 'segmented-item-active' => $role === null])>Semua ({{ $roleCounts->sum() }})</a>
            @foreach (\App\Enums\UserRole::cases() as $case)
                <a href="{{ route('admin.users.index', ['role' => $case->value]) }}" @class(['segmented-item', 'segmented-item-active' => $role === $case])>{{ $case->label() }} ({{ $roleCounts[$case->value] ?? 0 }})</a>
            @endforeach
        </div>
    </nav>

    <div class="card">
        <div class="table-wrapper" tabindex="0" role="region" aria-label="Daftar pengguna">
            <table class="data-table">
                <thead><tr><th scope="col">Nama</th><th scope="col">Peran</th><th scope="col">Keterangan</th><th scope="col"><span class="sr-only">Aksi</span></th></tr></thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr>
                            <th scope="row" class="font-normal">
                                <div class="flex items-center gap-3 text-left">
                                    <x-avatar :user="$user" />
                                    <div class="min-w-0"><p class="font-semibold text-ink">{{ $user->name }}</p><p class="truncate text-[0.8125rem] text-ink-muted">{{ $user->email }}</p></div>
                                </div>
                            </th>
                            <td data-label="Peran"><x-status-badge :status="$user->role" /></td>
                            <td data-label="Keterangan" class="text-ink-muted">
                                @if ($user->studentProfile)
                                    NIS {{ $user->studentProfile->nis }} · {{ $user->studentProfile->class_name }} · {{ $user->studentProfile->department->code }}
                                @elseif ($user->company)
                                    {{ $user->company->name }}
                                @elseif ($user->nip)
                                    NIP {{ $user->nip }}
                                @else
                                    Tidak ada
                                @endif
                            </td>
                            <td>
                                <div class="flex justify-end gap-1">
                                    <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-ghost btn-sm">Ubah</a>
                                    @unless ($user->is(auth()->user()))
                                        <x-confirm-dialog :id="'delete-user-'.$user->id" title="Hapus akun?" :action="route('admin.users.destroy', $user)"
                                                          :message="'Akun '.$user->name.' akan dihapus permanen.'" />
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3">{{ $users->links() }}</div>
    </div>
</x-layouts.dashboard>
