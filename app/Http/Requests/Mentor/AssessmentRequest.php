<?php

namespace App\Http\Requests\Mentor;

use Illuminate\Foundation\Http\FormRequest;

class AssessmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('assess', $this->route('internship'));
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'scores' => ['required', 'array', 'min:1'],
            'scores.*' => ['required', 'integer', 'between:0,100'],
            'attitude_score' => ['required', 'integer', 'between:0,100'],
            'final_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
