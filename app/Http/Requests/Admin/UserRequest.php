<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Password;

/**
 * Validasi akun pengguna dengan aturan kondisional per peran.
 */
class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var User|null $user */
        $user = $this->route('user');
        $role = $user?->role ?? UserRole::tryFrom((string) $this->input('role'));

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'role' => $user ? ['prohibited'] : ['required', new Enum(UserRole::class)],
            'password' => $user ? ['nullable', Password::defaults()] : ['required', Password::defaults()],
            'phone' => ['nullable', 'string', 'max:20'],
            'nip' => [Rule::requiredIf($role === UserRole::Teacher), 'nullable', 'string', 'max:30'],
            'company_id' => [Rule::requiredIf($role === UserRole::Mentor), 'nullable', 'integer', 'exists:companies,id'],
            'department_id' => [Rule::requiredIf($role === UserRole::Student), 'nullable', 'integer', 'exists:departments,id'],
            'nis' => [
                Rule::requiredIf($role === UserRole::Student), 'nullable', 'string', 'max:20',
                Rule::unique('student_profiles', 'nis')->ignore($user?->id, 'user_id'),
            ],
            'class_name' => [Rule::requiredIf($role === UserRole::Student), 'nullable', 'string', 'max:30'],
        ];
    }
}
