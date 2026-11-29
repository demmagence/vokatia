<x-layouts.dashboard :title="$company->exists ? 'Ubah Perusahaan' : 'Tambah Perusahaan'">
    <h1 class="page-title mb-6">{{ $company->exists ? 'Ubah Perusahaan Mitra' : 'Tambah Perusahaan Mitra' }}</h1>

    <form method="POST" action="{{ $company->exists ? route('admin.companies.update', $company) : route('admin.companies.store') }}"
          x-data="locationPicker({ lat: @js((float) old('latitude', $company->latitude)), lng: @js((float) old('longitude', $company->longitude)), radius: @js((int) old('radius_meters', $company->radius_meters)) })"
          class="grid gap-6 lg:grid-cols-5">
        @csrf
        @if ($company->exists) @method('PUT') @endif

        <div class="card space-y-4 p-6 lg:col-span-2">
            <x-field label="Nama perusahaan" name="name" required>
                <input id="name" name="name" value="{{ old('name', $company->name) }}" required class="form-input">
            </x-field>
            <x-field label="Bidang industri" name="industry_sector" required>
                <input id="industry_sector" name="industry_sector" value="{{ old('industry_sector', $company->industry_sector) }}" required class="form-input">
            </x-field>
            <x-field label="Alamat" name="address" required>
                <input id="address" name="address" value="{{ old('address', $company->address) }}" required class="form-input" autocomplete="street-address">
            </x-field>
            <x-field label="Kota" name="city" required>
                <input id="city" name="city" value="{{ old('city', $company->city) }}" required class="form-input" autocomplete="address-level2">
            </x-field>
            <div class="grid grid-cols-2 gap-4">
                <x-field label="Jam masuk" name="work_start_time" required>
                    <input id="work_start_time" name="work_start_time" type="time" value="{{ old('work_start_time', substr($company->work_start_time, 0, 5)) }}" required class="form-input">
                </x-field>
                <x-field label="Jam pulang" name="work_end_time" required>
                    <input id="work_end_time" name="work_end_time" type="time" value="{{ old('work_end_time', substr($company->work_end_time, 0, 5)) }}" required class="form-input">
                </x-field>
            </div>
            <x-field label="Toleransi keterlambatan (menit)" name="late_tolerance_minutes" required>
                <input id="late_tolerance_minutes" name="late_tolerance_minutes" type="number" min="0" max="120" value="{{ old('late_tolerance_minutes', $company->late_tolerance_minutes) }}" required class="form-input tabular-nums">
            </x-field>
        </div>

        <div class="card space-y-4 p-6 lg:col-span-3">
            <div>
                <h2 class="card-title">Titik pusat & radius geofence</h2>
                <p class="text-[0.8125rem] text-ink-muted">Klik peta untuk memindahkan titik lokasi perusahaan. Lingkaran menunjukkan area presensi yang sah.</p>
            </div>
            <div x-ref="map" class="h-80 w-full rounded-lg bg-surface-subtle" role="img" aria-label="Peta pemilih lokasi perusahaan"></div>
            <div class="grid grid-cols-3 gap-4">
                <x-field label="Latitude" name="latitude" required>
                    <input id="latitude" name="latitude" type="number" step="0.0000001" x-model.number="lat" required class="form-input tabular-nums">
                </x-field>
                <x-field label="Longitude" name="longitude" required>
                    <input id="longitude" name="longitude" type="number" step="0.0000001" x-model.number="lng" required class="form-input tabular-nums">
                </x-field>
                <x-field label="Radius (m)" name="radius_meters" required>
                    <input id="radius_meters" name="radius_meters" type="number" min="25" max="1000" x-model.number="radius" required class="form-input tabular-nums">
                </x-field>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('admin.companies.index') }}" class="btn btn-secondary">Batal</a>
                <button class="btn btn-primary">Simpan</button>
            </div>
        </div>
    </form>
</x-layouts.dashboard>
