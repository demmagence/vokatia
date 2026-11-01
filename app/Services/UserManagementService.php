<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Models\Internship;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Manajemen akun pengguna (4 peran) oleh Admin.
 */
class UserManagementService
{
    public function __construct(private readonly ActivityLogger $logger) {}

    /**
     * Membuat akun baru. Untuk Siswa, profil akademik dibuat dalam transaksi yang sama.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(User $admin, array $data): User
    {
        return DB::transaction(function () use ($admin, $data) {
            $role = UserRole::from($data['role']);

            $user = User::create([
                ...Arr::only($data, ['name', 'email', 'password', 'phone']),
                'role' => $role,
                'nip' => $role === UserRole::Teacher ? ($data['nip'] ?? null) : null,
                'company_id' => $role === UserRole::Mentor ? $data['company_id'] : null,
            ]);

            if ($role === UserRole::Student) {
                $user->studentProfile()->create(Arr::only($data, ['department_id', 'nis', 'class_name', 'phone']));
            }

            $this->logger->log($admin, 'user.created', $user, "Membuat akun {$role->label()}");

            return $user;
        });
    }

    /**
     * Memperbarui akun. Peran tidak dapat diubah agar relasi data historis tetap konsisten.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(User $admin, User $user, array $data): User
    {
        return DB::transaction(function () use ($admin, $user, $data) {
            $attributes = Arr::only($data, ['name', 'email', 'phone']);

            if (filled($data['password'] ?? null)) {
                $attributes['password'] = $data['password'];
            }

            if ($user->role === UserRole::Teacher) {
                $attributes['nip'] = $data['nip'] ?? null;
            }

            if ($user->role === UserRole::Mentor) {
                $attributes['company_id'] = $data['company_id'];
            }

            $user->update($attributes);

            if ($user->role === UserRole::Student) {
                $user->studentProfile()->updateOrCreate(
                    ['user_id' => $user->id],
                    Arr::only($data, ['department_id', 'nis', 'class_name', 'phone']),
                );
            }

            $this->logger->log($admin, 'user.updated', $user, 'Memperbarui akun pengguna');

            return $user;
        });
    }

    /**
     * Menghapus akun dengan pengaman integritas data.
     *
     * @throws BusinessRuleException Jika menghapus diri sendiri atau akun masih terkait penempatan PKL
     */
    public function delete(User $admin, User $user): void
    {
        if ($admin->is($user)) {
            throw new BusinessRuleException('Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $isLinked = Internship::query()
            ->where(fn ($query) => $query
                ->where('student_id', $user->id)
                ->orWhere('teacher_id', $user->id)
                ->orWhere('mentor_id', $user->id))
            ->exists();

        if ($isLinked) {
            throw new BusinessRuleException('Akun ini masih terkait dengan data penempatan PKL sehingga tidak dapat dihapus.');
        }

        $this->logger->log($admin, 'user.deleted', null, "Menghapus akun {$user->name} ({$user->email})");
        $user->delete();
    }
}
