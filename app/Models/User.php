<?php

namespace App\Models;

use App\Enums\InternshipStatus;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Kolom yang boleh diisi secara massal (proteksi mass assignment).
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'company_id',
        'nip',
        'phone',
        'avatar_path',
    ];

    /**
     * Kolom yang disembunyikan saat model diserialisasi.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Konversi tipe atribut.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    /**
     * Profil akademik (khusus Siswa).
     */
    public function studentProfile(): HasOne
    {
        return $this->hasOne(StudentProfile::class);
    }

    /**
     * Perusahaan tempat Mentor Industri bekerja.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Penempatan PKL yang sedang berjalan (khusus Siswa).
     */
    public function activeInternship(): HasOne
    {
        return $this->hasOne(Internship::class, 'student_id')
            ->where('status', InternshipStatus::Active)
            ->latestOfMany('start_date');
    }

    /**
     * Seluruh riwayat penempatan PKL siswa.
     */
    public function internships(): HasMany
    {
        return $this->hasMany(Internship::class, 'student_id');
    }

    /**
     * Penempatan PKL yang dibimbing oleh Guru ini.
     */
    public function supervisedInternships(): HasMany
    {
        return $this->hasMany(Internship::class, 'teacher_id');
    }

    /**
     * Penempatan PKL yang dibimbing oleh Mentor Industri ini.
     */
    public function mentoredInternships(): HasMany
    {
        return $this->hasMany(Internship::class, 'mentor_id');
    }

    /**
     * Memeriksa apakah pengguna memiliki salah satu peran yang diberikan.
     */
    public function hasRole(UserRole ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /**
     * Inisial nama untuk avatar default (mis. "Budi Santoso" -> "BS").
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->filter()
            ->take(2)
            ->map(fn (string $word) => Str::upper(Str::substr($word, 0, 1)))
            ->implode('');
    }

    /**
     * URL foto profil, atau null bila belum diunggah.
     */
    public function avatarUrl(): ?string
    {
        return $this->avatar_path ? Storage::disk('public')->url($this->avatar_path) : null;
    }
}
