<?php

namespace App\Models;

use App\Enums\InternshipStatus;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Internship extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'student_id',
        'company_id',
        'teacher_id',
        'mentor_id',
        'start_date',
        'end_date',
        'status',
        'attitude_score',
        'final_notes',
        'assessed_at',
        'certificate_code',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'immutable_date',
            'end_date' => 'immutable_date',
            'status' => InternshipStatus::class,
            'attitude_score' => 'integer',
            'assessed_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function mentor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mentor_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function journals(): HasMany
    {
        return $this->hasMany(Journal::class);
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class);
    }

    /**
     * Scope: hanya penempatan yang sedang berjalan.
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', InternshipStatus::Active);
    }

    /**
     * Scope: penempatan yang dibimbing oleh Guru tertentu.
     */
    public function scopeForTeacher(Builder $query, User $teacher): void
    {
        $query->where('teacher_id', $teacher->id);
    }

    /**
     * Scope: penempatan yang dibimbing oleh Mentor Industri tertentu.
     */
    public function scopeForMentor(Builder $query, User $mentor): void
    {
        $query->where('mentor_id', $mentor->id);
    }

    /**
     * Menghitung proporsi waktu PKL yang sudah berjalan (0.0 - 1.0).
     *
     * Dipakai untuk menghitung "target proporsional" kompetensi: siswa yang baru
     * berjalan 30% periode PKL tidak adil jika dibandingkan dengan target penuh.
     */
    public function elapsedRatio(?CarbonInterface $today = null): float
    {
        $today = CarbonImmutable::parse($today ?? now())->startOfDay();
        $totalDays = max(1, $this->start_date->diffInDays($this->end_date) + 1);
        $elapsedDays = $this->start_date->diffInDays($today, false) + 1;

        return round(min(1, max(0, $elapsedDays / $totalDays)), 4);
    }

    /**
     * Jumlah minggu tersisa hingga akhir periode PKL (dibulatkan ke atas).
     */
    public function remainingWeeks(?CarbonInterface $today = null): int
    {
        $today = CarbonImmutable::parse($today ?? now())->startOfDay();
        $remainingDays = max(0, $today->diffInDays($this->end_date, false));

        return (int) ceil($remainingDays / 7);
    }
}
