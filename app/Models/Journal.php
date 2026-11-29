<?php

namespace App\Models;

use App\Enums\JournalStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

class Journal extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'internship_id',
        'date',
        'title',
        'description',
        'duration_hours',
        'evidence_path',
        'status',
        'mentor_feedback',
        'reviewed_by',
        'reviewed_at',
        'submitted_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'status' => JournalStatus::class,
            'duration_hours' => 'decimal:1',
            'reviewed_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    public function internship(): BelongsTo
    {
        return $this->belongsTo(Internship::class);
    }

    /**
     * CP yang dikaitkan dengan jurnal beserta alokasi jam per CP.
     */
    public function competencies(): BelongsToMany
    {
        return $this->belongsToMany(Competency::class, 'journal_competency')->withPivot('hours');
    }

    /**
     * Mentor yang memvalidasi jurnal.
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Scope: jurnal yang menunggu validasi mentor.
     */
    public function scopePending(Builder $query): void
    {
        $query->where('status', JournalStatus::Pending);
    }

    /**
     * URL foto bukti kegiatan.
     */
    public function evidenceUrl(): ?string
    {
        return $this->evidence_path ? Storage::disk('public')->url($this->evidence_path) : null;
    }
}
