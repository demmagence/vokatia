<x-layouts.guest title="Masuk">
    @php
        $demoRoles = [
            ['role' => 'admin', 'label' => 'Admin Pokja PKL', 'desc' => 'Analitik sekolah, master data, penempatan, dan laporan'],
            ['role' => 'teacher', 'label' => 'Guru Pembimbing', 'desc' => 'Monitoring siswa bimbingan dan Skor Kesehatan PKL'],
            ['role' => 'mentor', 'label' => 'Mentor Industri', 'desc' => 'Validasi jurnal harian, dinas luar, dan penilaian akhir'],
            ['role' => 'student', 'label' => 'Siswa PKL', 'desc' => 'Presensi geofencing, jurnal harian, dan radar kompetensi'],
        ];
    @endphp

    {{-- Top architectural band menyatu dari y = 0 --}}
    <header class="relative overflow-hidden bg-forest text-white">
        <svg class="pointer-events-none absolute inset-0 size-full opacity-15" aria-hidden="true">
            <defs>
                <pattern id="vokatia-grid" width="32" height="32" patternUnits="userSpaceOnUse">
                    <path d="M 32 0 L 0 0 0 32" fill="none" stroke="#94b5af" stroke-width="0.75" />
                </pattern>
            </defs>
            <rect width="100%" height="100%" fill="url(#vokatia-grid)" />
        </svg>

        <div class="relative mx-auto max-w-3xl px-4 pt-10 pb-20 text-center sm:px-6">
            <div class="inline-flex items-center gap-3">
                <span class="flex size-10 items-center justify-center rounded-lg bg-brand-600 text-white">
                    <x-heroicon-s-academic-cap class="size-6" />
                </span>
                <span class="font-display text-2xl font-bold tracking-tight text-white">Vokatia</span>
            </div>
            <h1 class="font-display mt-5 text-3xl leading-tight font-bold tracking-[-0.03em] text-white sm:text-4xl">
                Monitoring PKL dan Pemetaan Kompetensi Siswa
            </h1>
            <p class="mx-auto mt-3 max-w-xl text-[0.9375rem] text-[#b8ccc8]">
                {{ config('vokatia.school_name') }}: setiap jam kerja di industri tercatat, tervalidasi mentor, dan terpetakan ke Capaian Pembelajaran.
            </p>
        </div>
    </header>

    <main class="relative z-10 mx-auto -mt-12 max-w-md px-4 pb-12 sm:px-0">
        <div class="card p-6 sm:p-8">
            <h2 class="font-display text-xl font-bold text-ink">Masuk ke akun Anda</h2>
            <p class="muted mt-1">Gunakan email dan kata sandi yang diberikan Pokja PKL.</p>

            <x-flash />

            <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">
                @csrf

                <x-field label="Email" name="email">
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                           class="form-input" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                </x-field>

                <x-field label="Kata sandi" name="password">
                    <input id="password" name="password" type="password" required autocomplete="current-password" class="form-input">
                </x-field>

                <label class="flex items-center gap-2 text-[0.875rem] text-ink-muted">
                    <input type="checkbox" name="remember" class="size-4 rounded border-[#cfd6cd] text-brand-600 focus:ring-brand-600">
                    Ingat saya di perangkat ini
                </label>

                <button type="submit" class="btn btn-primary w-full">Masuk</button>
            </form>
        </div>

        @if ($demoMode)
            <section class="mt-5 overflow-hidden rounded-xl border border-[#e2e6e0] bg-surface-subtle" aria-labelledby="demo-login-title">
                <div class="border-b border-[#e2e6e0] px-5 py-3.5">
                    <h2 id="demo-login-title" class="font-display text-[0.9375rem] font-semibold text-ink">1-Click Demo Quick Login</h2>
                    <p class="mt-0.5 text-[0.8125rem] text-ink-muted">Mode demo aktif (APP_DEMO=true). Pilih peran untuk masuk dengan data 1 bulan.</p>
                </div>

                <div class="divide-y divide-[#e2e6e0]">
                    @foreach ($demoRoles as $demo)
                        <form method="POST" action="{{ route('demo.login', $demo['role']) }}">
                            @csrf
                            <button type="submit" class="group flex w-full items-center justify-between gap-3 px-5 py-3 text-left transition-[background-color] duration-150 hover:bg-white focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-600">
                                <div class="min-w-0">
                                    <p class="text-[0.875rem] font-semibold text-ink group-hover:text-brand-700">{{ $demo['label'] }}</p>
                                    <p class="truncate text-[0.8125rem] text-ink-muted">{{ $demo['desc'] }}</p>
                                </div>
                                <x-heroicon-o-arrow-right class="size-4 shrink-0 text-ink-muted transition-transform duration-150 group-hover:translate-x-0.5 group-hover:text-brand-700" />
                            </button>
                        </form>
                    @endforeach
                </div>
            </section>
        @endif
    </main>
</x-layouts.guest>
