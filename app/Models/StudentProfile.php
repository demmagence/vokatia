<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentProfile extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = ['user_id', 'department_id', 'nis', 'class_name', 'phone'];

    /**
     * Akun pengguna pemilik profil.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Jurusan siswa (menentukan daftar CP yang harus dicapai).
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
