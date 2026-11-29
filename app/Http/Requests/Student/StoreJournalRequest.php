<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi format jurnal harian. Aturan bisnis (Anti-Rapel, total jam, CP milik jurusan)
 * diperiksa di JournalService agar dapat diuji terpisah dari HTTP layer.
 */
class StoreJournalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        $maxHours = config('vokatia.journal_max_hours');

        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'description' => ['required', 'string', 'min:30', 'max:3000'],
            'duration_hours' => ['required', 'numeric', 'min:0.5', "max:{$maxHours}"],
            'competencies' => ['required', 'array', 'min:1', 'max:5'],
            'competencies.*.id' => ['required', 'integer', 'distinct', 'exists:competencies,id'],
            'competencies.*.hours' => ['required', 'numeric', 'min:0.5', "max:{$maxHours}"],
            'evidence' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'competencies.required' => 'Pilih minimal satu Capaian Pembelajaran yang dikerjakan.',
            'description.min' => 'Deskripsi kegiatan minimal 30 karakter agar mentor dapat menilai dengan jelas.',
        ];
    }
}
