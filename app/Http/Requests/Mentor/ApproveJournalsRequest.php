<?php

namespace App\Http\Requests\Mentor;

use Illuminate\Foundation\Http\FormRequest;

class ApproveJournalsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Otorisasi per jurnal dilakukan di JournalReviewService (filter mentor_id di query).
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'journal_ids' => ['required', 'array', 'min:1', 'max:100'],
            'journal_ids.*' => ['integer', 'distinct'],
            'feedback' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'journal_ids.required' => 'Pilih minimal satu jurnal untuk disetujui.',
        ];
    }
}
