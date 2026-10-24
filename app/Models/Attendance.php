<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Attendance extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'internship_id',
        'date',
        'check_in',
        'check_out',
        'lat_in',
        'lng_in',
        'lat_out',
        'lng_out',
        'distance_in_meters',
        'distance_out_meters',
        'status',
        'notes',
        'photo_path',
        'verified_by',
        'verified_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'status' => AttendanceStatus::class,
            'lat_in' => 'float',
            'lng_in' => 'float',
            'lat_out' => 'float',
            'lng_out' => 'float',
            'distance_in_meters' => 'integer',
            'distance_out_meters' => 'integer',
            'verified_at' => 'datetime',
        ];
    }

    public function internship(): BelongsTo
    {
        return $this->belongsTo(Internship::class);
    }

    /**
     * Mentor yang memverifikasi presensi dinas luar.
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Presensi dinas luar yang belum diverifikasi Mentor.
     */
    public function isPendingVerification(): bool
    {
        return $this->status === AttendanceStatus::Offsite && $this->verified_at === null;
    }

    /**
     * URL foto selfie bukti dinas luar.
     */
    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }
}
