<?php

namespace App\Http\Requests\Admin;

use App\Enums\InternshipStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class InternshipRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validasi format; aturan bisnis (peran, mentor-perusahaan, satu penempatan aktif)
     * diperiksa di PlacementService.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'student_id' => ['required', 'integer', 'exists:users,id'],
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'teacher_id' => ['required', 'integer', 'exists:users,id'],
            'mentor_id' => ['required', 'integer', 'exists:users,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'status' => ['required', new Enum(InternshipStatus::class)],
        ];
    }
}
