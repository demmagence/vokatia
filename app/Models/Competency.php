<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Competency extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = ['department_id', 'code', 'title', 'description', 'target_hours'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'target_hours' => 'integer',
        ];
    }

    /**
     * Jurusan pemilik CP.
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Jurnal yang dikaitkan dengan CP ini beserta alokasi jamnya.
     */
    public function journals(): BelongsToMany
    {
        return $this->belongsToMany(Journal::class, 'journal_competency')->withPivot('hours');
    }
}
