<?php

namespace App\Services;

use App\Enums\InternshipStatus;
use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Models\Internship;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Manajemen penempatan PKL oleh Admin (Pokja PKL).
 */
class PlacementService
{
    public function __construct(private readonly ActivityLogger $logger) {}

    /**
     * Membuat penempatan PKL baru.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws BusinessRuleException Jika siswa sudah memiliki penempatan aktif atau mentor tidak sesuai perusahaan
     */
    public function create(User $admin, array $data): Internship
    {
        $this->assertValid($data);

        return DB::transaction(function () use ($admin, $data) {
            $internship = Internship::create([...$data, 'status' => $data['status'] ?? InternshipStatus::Active]);

            $this->logger->log($admin, 'internship.created', $internship, 'Membuat penempatan PKL');

            return $internship;
        });
    }

    /**
     * Memperbarui penempatan PKL dan mencatat perubahan kolom ke audit trail.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws BusinessRuleException
     */
    public function update(User $admin, Internship $internship, array $data): Internship
    {
        $this->assertValid($data, $internship);

        return DB::transaction(function () use ($admin, $internship, $data) {
            $internship->fill($data);
            $changes = collect($internship->getDirty())
                ->map(fn ($value, string $key) => ['from' => $internship->getOriginal($key), 'to' => $value]);

            $internship->save();

            if ($changes->isNotEmpty()) {
                $this->logger->log($admin, 'internship.updated', $internship, 'Mengubah penempatan PKL', $changes->all());
            }

            return $internship;
        });
    }

    /**
     * Validasi aturan bisnis penempatan.
     *
     * 1. Seorang siswa hanya boleh memiliki satu penempatan aktif.
     * 2. Mentor Industri harus bekerja di perusahaan tempat penempatan.
     * 3. Peran setiap pihak harus sesuai (siswa, guru, mentor).
     *
     * @param  array<string, mixed>  $data
     *
     * @throws BusinessRuleException
     */
    private function assertValid(array $data, ?Internship $current = null): void
    {
        $people = User::query()
            ->whereIn('id', [$data['student_id'], $data['teacher_id'], $data['mentor_id']])
            ->get(['id', 'role', 'company_id'])
            ->keyBy('id');

        $student = $people->get((int) $data['student_id']);
        $teacher = $people->get((int) $data['teacher_id']);
        $mentor = $people->get((int) $data['mentor_id']);

        if ($student?->role !== UserRole::Student || $teacher?->role !== UserRole::Teacher || $mentor?->role !== UserRole::Mentor) {
            throw new BusinessRuleException('Peran siswa, guru pembimbing, atau mentor industri tidak sesuai.');
        }

        if ((int) $mentor->company_id !== (int) $data['company_id']) {
            throw new BusinessRuleException('Mentor industri yang dipilih tidak bekerja di perusahaan tersebut.');
        }

        $status = $data['status'] ?? InternshipStatus::Active->value;
        $status = $status instanceof InternshipStatus ? $status : InternshipStatus::from($status);

        $hasOtherActive = $status === InternshipStatus::Active && Internship::query()
            ->active()
            ->where('student_id', $student->id)
            ->when($current, fn ($query) => $query->whereKeyNot($current->id))
            ->exists();

        if ($hasOtherActive) {
            throw new BusinessRuleException('Siswa ini sudah memiliki penempatan PKL yang sedang berjalan.');
        }
    }
}
