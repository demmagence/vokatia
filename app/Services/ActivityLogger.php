<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Pencatat audit trail untuk aksi-aksi penting di dalam sistem.
 */
class ActivityLogger
{
    /**
     * Menyimpan satu entri log aktivitas.
     *
     * @param  User|null  $user  Pelaku aksi (null untuk proses sistem/terjadwal)
     * @param  string  $action  Kode aksi bertitik, mis. "journal.approved"
     * @param  Model|null  $subject  Objek yang dikenai aksi
     * @param  string  $description  Deskripsi singkat berbahasa Indonesia
     * @param  array<string, mixed>  $properties  Data tambahan (nilai lama/baru, jumlah, dsb.)
     */
    public function log(
        ?User $user,
        string $action,
        ?Model $subject,
        string $description,
        array $properties = [],
    ): ActivityLog {
        return ActivityLog::create([
            'user_id' => $user?->id,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'description' => $description,
            'properties' => $properties ?: null,
            'ip_address' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }
}
