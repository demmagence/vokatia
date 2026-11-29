<x-dynamic-component :component="$layout" title="Profil">
    <div class="mx-auto max-w-2xl space-y-4">
        <section class="card p-5">
            <div class="flex items-center gap-4">
                <x-avatar :user="$user" size="size-16" class="text-lg" />
                <div class="min-w-0">
                    <h1 class="font-display truncate text-lg font-bold text-ink">{{ $user->name }}</h1>
                    <p class="truncate text-[0.875rem] text-ink-muted">{{ $user->email }}</p>
                    <x-status-badge :status="$user->role" class="mt-1" />
                </div>
            </div>

            <dl class="mt-5 grid grid-cols-2 gap-3 text-[0.875rem]">
                @if ($user->studentProfile)
                    <div><dt class="text-[0.8125rem] text-ink-muted">NIS</dt><dd class="font-medium tabular-nums">{{ $user->studentProfile->nis }}</dd></div>
                    <div><dt class="text-[0.8125rem] text-ink-muted">Kelas</dt><dd class="font-medium">{{ $user->studentProfile->class_name }}</dd></div>
                    <div class="col-span-2"><dt class="text-[0.8125rem] text-ink-muted">Jurusan</dt><dd class="font-medium">{{ $user->studentProfile->department->name }}</dd></div>
                @endif
                @if ($user->nip)
                    <div><dt class="text-[0.8125rem] text-ink-muted">NIP</dt><dd class="font-medium tabular-nums">{{ $user->nip }}</dd></div>
                @endif
                @if ($user->company)
                    <div class="col-span-2"><dt class="text-[0.8125rem] text-ink-muted">Perusahaan</dt><dd class="font-medium">{{ $user->company->name }}</dd></div>
                @endif
            </dl>
        </section>

        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="card space-y-4 p-5">
            @csrf
            @method('PUT')
            <h2 class="card-title">Perbarui profil</h2>

            <x-field label="Nomor telepon" name="phone">
                <input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" autocomplete="tel" inputmode="tel" class="form-input">
            </x-field>

            <x-field label="Foto profil" name="avatar" hint="JPG/PNG/WebP, maksimal 1 MB.">
                <input id="avatar" name="avatar" type="file" accept="image/*" aria-describedby="avatar-hint"
                       class="block w-full text-[0.875rem] text-ink-muted file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-[0.8125rem] file:font-semibold file:text-brand-700">
            </x-field>

            <fieldset class="space-y-4 rounded-lg border border-[#e2e6e0] p-4">
                <legend class="px-1 text-[0.875rem] font-semibold text-ink">Ganti kata sandi (opsional)</legend>
                <x-field label="Kata sandi saat ini" name="current_password">
                    <input id="current_password" name="current_password" type="password" autocomplete="current-password" class="form-input">
                </x-field>
                <x-field label="Kata sandi baru" name="password" hint="Minimal 8 karakter, mengandung huruf dan angka.">
                    <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" class="form-input" aria-describedby="password-hint">
                </x-field>
                <x-field label="Konfirmasi kata sandi baru" name="password_confirmation">
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="form-input">
                </x-field>
            </fieldset>

            <button type="submit" class="btn btn-primary w-full sm:w-auto">Simpan perubahan</button>
        </form>

        @if ($user->role === \App\Enums\UserRole::Student)
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="btn btn-secondary w-full text-rose-600">
                    <x-heroicon-o-arrow-right-start-on-rectangle class="size-5" /> Keluar
                </button>
            </form>
        @endif
    </div>
</x-dynamic-component>
