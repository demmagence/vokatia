<x-layouts.guest title="Masuk">
    @php
        $demoRoles = [
            ['role' => 'admin', 'label' => 'Admin Pokja PKL', 'desc' => 'Analitik global, master data, laporan', 'icon' => 'heroicon-o-presentation-chart-line', 'tone' => 'bg-violet-100 text-violet-700'],
            ['role' => 'teacher', 'label' => 'Guru Pembimbing', 'desc' => 'Monitoring siswa & skor kesehatan PKL', 'icon' => 'heroicon-o-academic-cap', 'tone' => 'bg-sky-100 text-sky-700'],
            ['role' => 'mentor', 'label' => 'Mentor Industri', 'desc' => 'Validasi jurnal & verifikasi dinas luar', 'icon' => 'heroicon-o-building-office-2', 'tone' => 'bg-amber-100 text-amber-700'],
            ['role' => 'student', 'label' => 'Siswa PKL', 'desc' => 'Presensi GPS, jurnal, radar kompetensi', 'icon' => 'heroicon-o-device-phone-mobile', 'tone' => 'bg-emerald-100 text-emerald-700'],
        ];
    @endphp

    <div class="mx-auto grid min-h-dvh max-w-6xl items-center gap-10 px-4 py-10 lg:grid-cols-2 lg:px-8">
        {{-- Panel identitas aplikasi --}}
        <section class="hidden lg:block">
            <div class="flex items-center gap-3">
                <span class="flex size-12 items-center justify-center rounded-2xl bg-brand-600 text-white shadow-lg shadow-brand-600/30">
                    <x-heroicon-s-academic-cap class="size-7" />
                </span>
                <div>
                    <p class="text-2xl font-bold tracking-tight text-slate-900">Vokatia</p>
                    <p class="text-sm text-slate-500">{{ config('vokatia.school_name') }}</p>
                </div>
            </div>

            <h1 class="mt-10 text-4xl leading-tight font-bold tracking-tight text-balance text-slate-900">
                Monitoring PKL & pemetaan kompetensi siswa SMK, <span class="text-brand-600">end-to-end.</span>
            </h1>
            <p class="mt-4 max-w-lg text-pretty text-slate-600">
                Setiap jam kerja siswa di industri tercatat, tervalidasi mentor, dan terpetakan ke Capaian Pembelajaran —
                sehingga sekolah tahu kompetensi mana yang benar-benar terbentuk.
            </p>

            <ul class="mt-8 space-y-4">
                @foreach ([
                    ['heroicon-o-map-pin', 'Smart Geofencing', 'Presensi berbasis radius GPS dengan Haversine Formula di server.'],
                    ['heroicon-o-chart-pie', 'Skill-Gap Analyzer', 'Radar chart kesenjangan kompetensi dari jurnal yang tervalidasi.'],
                    ['heroicon-o-lock-closed', 'Anti-Rapel', 'Jurnal terkunci setelah H+2 agar tidak diisi menumpuk di akhir bulan.'],
                ] as [$icon, $heading, $text])
                    <li class="flex gap-3">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-white text-brand-600 shadow-sm ring-1 ring-slate-200">
                            <x-dynamic-component :component="$icon" class="size-5" />
                        </span>
                        <div>
                            <p class="text-sm font-semibold text-slate-900">{{ $heading }}</p>
                            <p class="text-sm text-slate-500">{{ $text }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>

        {{-- Form login --}}
        <section class="mx-auto w-full max-w-md">
            <div class="card p-6 sm:p-8">
                <div class="mb-6 lg:hidden">
                    <p class="text-2xl font-bold tracking-tight text-slate-900">Vokatia</p>
                    <p class="text-sm text-slate-500">{{ config('vokatia.school_name') }}</p>
                </div>

                <h2 class="text-lg font-semibold text-slate-900">Masuk ke akun Anda</h2>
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

                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="remember" class="size-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                        Ingat saya di perangkat ini
                    </label>

                    <button type="submit" class="btn btn-primary w-full">Masuk</button>
                </form>
            </div>

            @if ($demoMode)
                <div class="card mt-5 p-5">
                    <div class="flex items-center gap-2">
                        <x-heroicon-o-bolt class="size-5 text-amber-500" />
                        <h2 class="text-sm font-semibold text-slate-900">1-Click Demo Quick Login</h2>
                    </div>
                    <p class="muted mt-1 text-xs">Mode demo aktif (<code>APP_DEMO=true</code>). Pilih peran untuk langsung masuk dengan data dummy 1 bulan.</p>

                    <div class="mt-4 grid grid-cols-2 gap-3">
                        @foreach ($demoRoles as $demo)
                            <form method="POST" action="{{ route('demo.login', $demo['role']) }}">
                                @csrf
                                <button type="submit" class="group flex h-full w-full flex-col items-start gap-2 rounded-xl border border-slate-200 bg-white p-3 text-left transition hover:border-brand-300 hover:shadow-md focus-visible:outline-2 focus-visible:outline-brand-600">
                                    <span class="flex size-8 items-center justify-center rounded-lg {{ $demo['tone'] }}">
                                        <x-dynamic-component :component="$demo['icon']" class="size-4" />
                                    </span>
                                    <span class="text-sm font-semibold text-slate-900 group-hover:text-brand-700">{{ $demo['label'] }}</span>
                                    <span class="text-xs leading-snug text-slate-500">{{ $demo['desc'] }}</span>
                                </button>
                            </form>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>
    </div>
</x-layouts.guest>
