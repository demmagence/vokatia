<x-layouts.dashboard title="Log Aktivitas">
    <x-page-header title="Log Aktivitas" description="Audit trail aksi penting: login, presensi, validasi jurnal, penilaian, dan perubahan data." />

    <nav class="mb-4 flex flex-wrap gap-2" aria-label="Filter kelompok aksi">
        <a href="{{ route('admin.activity-logs.index') }}" @class(['tab', 'tab-active' => $group === ''])>Semua</a>
        @foreach ($groups as $key => $label)
            <a href="{{ route('admin.activity-logs.index', ['group' => $key]) }}" @class(['tab', 'tab-active' => $group === $key])>{{ $label }}</a>
        @endforeach
    </nav>

    <div class="card">
        <div class="table-wrapper" tabindex="0" role="region" aria-label="Tabel log aktivitas">
            <table class="data-table">
                <thead><tr><th scope="col">Waktu</th><th scope="col">Pengguna</th><th scope="col">Aksi</th><th scope="col">Deskripsi</th><th scope="col">IP</th></tr></thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <th scope="row" class="font-normal whitespace-nowrap text-slate-600">{{ $log->created_at->translatedFormat('d M Y H:i') }}</th>
                            <td data-label="Pengguna">
                                @if ($log->user)
                                    <p class="font-medium text-slate-800">{{ $log->user->name }}</p><p class="text-xs text-slate-500">{{ $log->user->role->label() }}</p>
                                @else
                                    <span class="text-slate-400">Sistem</span>
                                @endif
                            </td>
                            <td data-label="Aksi"><code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-700">{{ $log->action }}</code></td>
                            <td data-label="Deskripsi">{{ $log->description }}</td>
                            <td data-label="IP" class="text-xs text-slate-500 tabular-nums">{{ $log->ip_address ?? '—' }}</td>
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
