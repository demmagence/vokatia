<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    /**
     * Audit trail aksi penting, dapat difilter berdasarkan kelompok aksi (mis. "journal").
     */
    public function __invoke(Request $request): View
    {
        $group = (string) $request->query('group');

        return view('admin.activity-logs', [
            'logs' => ActivityLog::query()
                ->with('user:id,name,role')
                ->when($group !== '', fn ($query) => $query->where('action', 'like', "{$group}.%"))
                ->latest('created_at')
                ->latest('id')
                ->paginate(20)
                ->withQueryString(),
            'group' => $group,
            'groups' => [
                'auth' => 'Autentikasi',
                'attendance' => 'Presensi',
                'journal' => 'Jurnal',
                'assessment' => 'Penilaian',
                'internship' => 'Penempatan',
                'user' => 'Pengguna',
            ],
        ]);
    }
}
