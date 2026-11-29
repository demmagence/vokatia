<?php

namespace App\Http\Requests\Student;

/**
 * Validasi perubahan jurnal (tanggal tidak dapat diubah).
 */
class UpdateJournalRequest extends StoreJournalRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('journal'));
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules['date']);

        return $rules;
    }
}
