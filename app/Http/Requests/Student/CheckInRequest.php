<?php

namespace App\Http\Requests\Student;

/**
 * Validasi check-in. Alasan & foto bersifat opsional di level request;
 * kewajibannya (bila di luar radius) ditentukan AttendanceService setelah jarak dihitung.
 */
class CheckInRequest extends LocationRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'notes' => ['nullable', 'string', 'max:500'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
