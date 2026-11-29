<x-layouts.student title="Presensi" heading="Presensi Harian">
    <section x-data="attendancePanel({
                company: { lat: {{ $company->latitude }}, lng: {{ $company->longitude }}, radius: {{ $company->radius_meters }}, name: @js($company->name) },
                urls: { preview: @js(route('student.attendance.preview')), checkIn: @js(route('student.attendance.check-in')), checkOut: @js(route('student.attendance.check-out')) },
                demo: @js($demoMode),
             })" class="card overflow-hidden">

        <div x-ref="map" class="h-64 w-full bg-slate-100" role="img" aria-label="Peta lokasi industri dan radius presensi"></div>

        <div class="space-y-4 p-4">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-slate-900">{{ $company->name }}</p>
                    <p class="text-xs text-slate-500">
                        Radius {{ $company->radius_meters }} m · Jam masuk {{ substr($company->work_start_time, 0, 5) }}
                        (toleransi {{ $company->late_tolerance_minutes }} menit)
                    </p>
                </div>
                @if ($today)
                    <x-status-badge :status="$today->status" />
                @endif
            </div>

            {{-- Hasil perhitungan jarak dari server --}}
            <template x-if="geo">
                <div :class="geo.within_radius ? 'bg-emerald-50 text-emerald-800 ring-emerald-200' : 'bg-amber-50 text-amber-800 ring-amber-200'"
                     class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm ring-1" role="status">
                    <x-heroicon-o-signal class="size-5 shrink-0" />
                    <p>
                        Jarak Anda <strong x-text="geo.distance_meters + ' m'"></strong> dari lokasi.
                        <span x-show="geo.within_radius">Anda berada di dalam radius.</span>
                        <span x-show="!geo.within_radius">Di luar radius <span x-text="geo.overflow_meters"></span> m — presensi akan dicatat sebagai <strong>Dinas Luar</strong>.</span>
                    </p>
                </div>
            </template>

            <p x-show="error" x-text="error" class="rounded-xl bg-rose-50 px-3 py-2.5 text-sm text-rose-700 ring-1 ring-rose-200" role="alert"></p>
            <p x-show="success" x-text="success" class="rounded-xl bg-emerald-50 px-3 py-2.5 text-sm text-emerald-700 ring-1 ring-emerald-200" role="status"></p>

            @if (! $today || ($today->check_in && ! $today->check_out))
                <button type="button" @click="locate()" :disabled="locating" class="btn btn-secondary w-full">
                    <x-heroicon-o-map-pin class="size-5" />
                    <span x-text="locating ? 'Mencari lokasi…' : (position ? 'Perbarui lokasi GPS' : 'Ambil lokasi GPS saya')"></span>
                </button>

                @if ($demoMode)
                    <div class="rounded-xl border border-dashed border-amber-300 bg-amber-50/60 p-3">
                        <p class="flex items-center gap-1.5 text-xs font-semibold text-amber-800">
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
                <div x-show="requiresReason" x-transition class="space-y-3 rounded-xl bg-slate-50 p-3 ring-1 ring-slate-200">
                    <div>
                        <label for="notes" class="form-label">Alasan dinas luar <span class="text-rose-500">*</span></label>
                        <textarea id="notes" x-model="notes" rows="2" maxlength="500" class="form-input" placeholder="Contoh: Instalasi jaringan di kantor klien bersama tim teknisi"></textarea>
                    </div>
                    <div>
                        <label for="photo" class="form-label">Foto selfie di lokasi <span class="text-rose-500">*</span></label>
                        <input id="photo" type="file" accept="image/*" capture="user" @change="onPhotoSelected($event)"
                               class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-brand-700">
                        <template x-if="photoPreview">
                            <div class="mt-2 flex items-center gap-3">
                                <img :src="photoPreview" alt="Pratinjau foto selfie" class="size-16 rounded-lg object-cover">
                                <span class="text-xs text-slate-500">Dikompres: <span x-text="photoInfo"></span></span>
                            </div>
                        </template>
                    </div>
                </div>

                <button type="button" @click="checkIn()" :disabled="!position || loading" class="btn btn-primary w-full py-3 text-base">
                    <x-heroicon-o-finger-print class="size-5" />
                    <span x-text="loading ? 'Memproses…' : 'Presensi Masuk'"></span>
                </button>
            @elseif ($today->check_in && ! $today->check_out)
                <button type="button" @click="checkOut()" :disabled="!position || loading" class="btn btn-primary w-full py-3 text-base">
                    <x-heroicon-o-arrow-right-start-on-rectangle class="size-5" />
                    <span x-text="loading ? 'Memproses…' : 'Presensi Pulang'"></span>
                </button>
            @else
                <p class="rounded-xl bg-slate-50 px-3 py-3 text-center text-sm text-slate-600">
                    @if ($today->check_out)
                        Presensi hari ini lengkap: masuk {{ substr($today->check_in, 0, 5) }}, pulang {{ substr($today->check_out, 0, 5) }}.
                    @else
                        Status hari ini: {{ $today->status->label() }}.
                    @endif
                </p>
            @endif

            @if ($today?->isPendingVerification())
                <p class="flex items-center gap-2 text-xs text-sky-700"><x-heroicon-o-clock class="size-4" /> Presensi dinas luar menunggu verifikasi mentor.</p>
            @endif
        </div>
    </section>

    <section class="card mt-4 p-4">
        <h2 class="card-title mb-3">Riwayat Presensi</h2>
        <x-attendance-calendar :calendar="$calendar" route="student.attendance.index" />
    </section>
</x-layouts.student>
