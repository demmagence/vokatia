<x-layouts.dashboard title="Log Aktivitas">
    <x-page-header title="Log Aktivitas" description="Audit trail aksi penting: login, presensi, validasi jurnal, penilaian, dan perubahan data." />

    <nav class="mb-4" aria-label="Filter kelompok aksi">
        <div class="segmented">
            <a href="{{ route('admin.activity-logs.index') }}" @class(['segmented-item', 'segmented-item-active' => $group === ''])>Semua</a>
            @foreach ($groups as $key => $label)
                <a href="{{ route('admin.activity-logs.index', ['group' => $key]) }}" @class(['segmented-item', 'segmented-item-active' => $group === $key])>{{ $label }}</a>
            @endforeach
        </div>
    </nav>

    <div class="card">
        <div class="table-wrapper" tabindex="0" role="region" aria-label="Tabel log aktivitas">
            <table class="data-table">
                <thead><tr><th scope="col">Waktu</th><th scope="col">Pengguna</th><th scope="col">Aksi</th><th scope="col">Deskripsi</th><th scope="col">IP</th></tr></thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <th scope="row" class="font-normal whitespace-nowrap text-ink-muted tabular-nums">{{ $log->created_at->translatedFormat('d M Y H:i') }}</th>
                            <td data-label="Pengguna">
                                @if ($log->user)
                                    <p class="font-medium text-ink">{{ $log->user->name }}</p><p class="text-[0.8125rem] text-ink-muted">{{ $log->user->role->label() }}</p>
                                @else
                                    <span class="text-ink-muted">Sistem</span>
                                @endif
                            </td>
                            <td data-label="Aksi" class="text-[0.8125rem] font-medium text-ink-muted">{{ $log->action }}</td>
                            <td data-label="Deskripsi">{{ $log->description }}</td>
                            <td data-label="IP" class="text-[0.8125rem] text-ink-muted tabular-nums">{{ $log->ip_address ?? 'Tidak tersedia' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-empty-state title="Belum ada aktivitas" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3">{{ $logs->links() }}</div>
    </div>
</x-layouts.dashboard>
