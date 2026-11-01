<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Assessment;
use App\Models\Competency;
use App\Models\Internship;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Penilaian akhir PKL oleh Mentor Industri (nilai per CP + nilai sikap).
 */
class AssessmentService
{
    /**
     * Bobot nilai CP dan nilai sikap terhadap nilai akhir.
     */
    private const COMPETENCY_WEIGHT = 0.7;

    private const ATTITUDE_WEIGHT = 0.3;

    public function __construct(private readonly ActivityLogger $logger) {}

    /**
     * Menyimpan penilaian akhir secara atomik.
     *
     * Dalam satu transaksi: upsert nilai seluruh CP, simpan nilai sikap & catatan,
     * lalu terbitkan kode sertifikat (ULID) bila belum ada. Bila salah satu langkah
     * gagal, seluruh perubahan dibatalkan sehingga tidak ada penilaian setengah jadi.
     *
     * @param  array<int|string, int|string>  $scores  Peta competency_id => nilai (0-100)
     *
     * @throws BusinessRuleException Jika ada CP yang bukan milik jurusan siswa atau belum dinilai
     */
    public function submit(User $mentor, Internship $internship, array $scores, int $attitudeScore, ?string $notes): Internship
    {
        $internship->loadMissing('student.studentProfile');

        $competencyIds = Competency::query()
            ->where('department_id', $internship->student->studentProfile->department_id)
            ->pluck('id')
            ->all();

        $submittedIds = array_map('intval', array_keys($scores));
        sort($submittedIds);
        sort($competencyIds);

        if ($submittedIds !== $competencyIds) {
            throw new BusinessRuleException('Seluruh Capaian Pembelajaran jurusan siswa wajib dinilai.');
        }

        DB::transaction(function () use ($mentor, $internship, $scores, $attitudeScore, $notes) {
            $timestamp = now();

            Assessment::upsert(
                collect($scores)->map(fn ($score, $competencyId) => [
                    'internship_id' => $internship->id,
                    'competency_id' => (int) $competencyId,
                    'score' => (int) $score,
                    'assessed_by' => $mentor->id,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ])->values()->all(),
                uniqueBy: ['internship_id', 'competency_id'],
                update: ['score', 'assessed_by', 'updated_at'],
            );

            $internship->update([
                'attitude_score' => $attitudeScore,
                'final_notes' => $notes,
                'assessed_at' => $timestamp,
                'certificate_code' => $internship->certificate_code ?? (string) Str::ulid(),
            ]);

            $this->logger->log($mentor, 'assessment.submitted', $internship, 'Memberikan penilaian akhir PKL', [
                'attitude_score' => $attitudeScore,
            ]);
        });

        return $internship;
    }

    /**
     * Ringkasan nilai akhir: rata-rata nilai CP, nilai sikap, nilai akhir berbobot, dan predikat.
     *
     * @return array{competency_average: float, attitude: int, final: int, predicate: string}|null
     */
    public function summary(Internship $internship): ?array
    {
        if ($internship->assessed_at === null) {
            return null;
        }

        $average = round((float) $internship->assessments()->avg('score'), 1);
        $final = (int) round($average * self::COMPETENCY_WEIGHT + $internship->attitude_score * self::ATTITUDE_WEIGHT);

        return [
            'competency_average' => $average,
            'attitude' => (int) $internship->attitude_score,
            'final' => $final,
            'predicate' => $this->predicate($final),
        ];
    }

    /**
     * Predikat nilai akhir.
     */
    public function predicate(int $score): string
    {
        return match (true) {
            $score >= 90 => 'Sangat Baik',
            $score >= 80 => 'Baik',
            $score >= 70 => 'Cukup',
            default => 'Perlu Bimbingan',
        };
    }
}
