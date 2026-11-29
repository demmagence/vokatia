<x-layouts.student title="Presensi" heading="Presensi Harian">
    <section x-data="attendancePanel({
                company: { lat: {{ $company->latitude }}, lng: {{ $company->longitude }}, radius: {{ $company->radius_meters }}, name: @js($company->name) },
                urls: { preview: @js(route('student.attendance.preview')), checkIn: @js(route('student.attendance.check-in')), checkOut: @js(route('student.attendance.check-out')) },
                demo: @js($demoMode),
             })" class="card overflow-hidden">

        <div x-ref="map" class="h-64 w-full bg-surface-subtle" role="img" aria-label="Peta lokasi industri dan radius presensi"></div>

        <div class="space-y-4 p-4">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <h1 class="font-display truncate text-base font-bold text-ink">{{ $company->name }}</h1>
                    <p class="text-[0.8125rem] text-ink-muted tabular-nums">
                        Radius {{ $company->radius_meters }} m · Masuk {{ substr($company->work_start_time, 0, 5) }}
                        (toleransi {{ $company->late_tolerance_minutes }} menit)
                    </p>
                </div>
                @if ($today)
                    <x-status-badge :status="$today->status" />
                @endif
            </div>

            {{-- Hasil perhitungan jarak dari server --}}
            <template x-if="geo">
                <div :class="geo.within_radius ? 'bg-emerald-50 text-emerald-900 ring-emerald-200' : 'bg-amber-50 text-amber-900 ring-amber-200'"
                     class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-[0.875rem] ring-1" role="status">
                    <x-heroicon-o-signal class="size-5 shrink-0" />
                    <p>
                        Jarak Anda <strong class="tabular-nums" x-text="geo.distance_meters + ' m'"></strong> dari lokasi.
                        <span x-show="geo.within_radius">Anda berada di dalam radius.</span>
                        <span x-show="!geo.within_radius">Di luar radius <span class="tabular-nums" x-text="geo.overflow_meters"></span> m: presensi dicatat sebagai <strong>Dinas Luar</strong>.</span>
                    </p>
                </div>
            </template>

            <p x-show="error" x-text="error" class="rounded-lg bg-rose-50 px-3.5 py-2.5 text-[0.875rem] text-rose-800 ring-1 ring-rose-200" role="alert"></p>
            <p x-show="success" x-text="success" class="rounded-lg bg-emerald-50 px-3.5 py-2.5 text-[0.875rem] text-emerald-800 ring-1 ring-emerald-200" role="status"></p>

            @if (! $today || ($today->check_in && ! $today->check_out))
                <button type="button" @click="locate()" :disabled="locating" class="btn btn-secondary w-full">
                    <x-heroicon-o-map-pin class="size-5" />
                    <span x-text="locating ? 'Mencari lokasi…' : (position ? 'Perbarui lokasi GPS' : 'Ambil lokasi GPS saya')"></span>
                </button>

                @if ($demoMode)
                    <div class="rounded-lg border border-dashed border-amber-300 bg-amber-50/60 p-3">
                        <p class="flex items-center gap-1.5 text-[0.8125rem] font-semibold text-amber-900">
                            <x-heroicon-o-beaker class="size-4" /> Mode Simulasi GPS (khusus demo)
                        </p>
                        <div class="mt-2 grid grid-cols-2 gap-2">
                            <button type="button" @click="simulate(true)" class="btn btn-secondary btn-sm">Di lokasi industri</button>
                            <button type="button" @click="simulate(false)" class="btn btn-secondary btn-sm">Di luar radius</button>
                        </div>
                    </div>
                @endif
            @endif

            @if (! $today)
                {{-- Form tambahan untuk dinas luar (muncul otomatis bila di luar radius) --}}
                <div x-show="requiresReason" x-transition class="space-y-3 rounded-lg border border-[#e2e6e0] bg-surface-subtle p-3.5">
                    <div>
                        <label for="notes" class="form-label">Alasan dinas luar <span class="text-rose-500">*</span></label>
                        <textarea id="notes" x-model="notes" rows="2" maxlength="500" class="form-input" placeholder="Contoh: Instalasi jaringan di kantor klien bersama tim teknisi"></textarea>
                    </div>
                    <div>
                        <label for="photo" class="form-label">Foto selfie di lokasi <span class="text-rose-500">*</span></label>
                        <input id="photo" type="file" accept="image/*" capture="user" @change="onPhotoSelected($event)"
                               class="block w-full text-[0.875rem] text-ink-muted file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-[0.8125rem] file:font-semibold file:text-brand-700">
                        <template x-if="photoPreview">
                            <div class="mt-2 flex items-center gap-3">
                                <img :src="photoPreview" alt="Pratinjau foto selfie" class="size-16 rounded-lg object-cover">
                                <span class="text-[0.8125rem] text-ink-muted">Dikompres: <span x-text="photoInfo"></span></span>
                            </div>
                        </template>
                    </div>
                </div>

                <button type="button" @click="checkIn()" :disabled="!position || loading" class="btn btn-primary w-full py-3">
                    <x-heroicon-o-finger-print class="size-5" />
                    <span x-text="loading ? 'Memproses…' : 'Presensi Masuk'"></span>
                </button>
            @elseif ($today->check_in && ! $today->check_out)
                <button type="button" @click="checkOut()" :disabled="!position || loading" class="btn btn-primary w-full py-3">
                    <x-heroicon-o-arrow-right-start-on-rectangle class="size-5" />
                    <span x-text="loading ? 'Memproses…' : 'Presensi Pulang'"></span>
                </button>
            @else
                <p class="rounded-lg bg-surface-subtle px-3 py-3 text-center text-[0.875rem] text-ink-muted tabular-nums">
                    @if ($today->check_out)
                        Presensi hari ini lengkap: masuk {{ substr($today->check_in, 0, 5) }}, pulang {{ substr($today->check_out, 0, 5) }}.
                    @else
                        Status hari ini: {{ $today->status->label() }}.
                    @endif
                </p>
            @endif

            @if ($today?->isPendingVerification())
                <p class="flex items-center gap-2 text-[0.8125rem] text-sky-700"><x-heroicon-o-clock class="size-4" /> Presensi dinas luar menunggu verifikasi mentor.</p>
            @endif
        </div>
    </section>

    <section class="card mt-4 p-4">
        <h2 class="card-title mb-3">Riwayat Presensi</h2>
        <x-attendance-calendar :calendar="$calendar" route="student.attendance.index" />
    </section>
</x-layouts.student>
