<?php

namespace App\Modules\Authorization;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'current_password' => [
                'required',
                'string',
                'current_password',
            ],
            'new_password' => [
                'required',
                'string',
                'confirmed',
                'different:current_password',
                Password::min(8)->mixedCase()->numbers(),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required' => 'Please enter your current password.',
            'current_password.string' => 'The current password must be a valid string.',
            'current_password.current_password' => 'The current password is incorrect.',

            'new_password.required' => 'Please enter your new password.',
            'new_password.string' => 'The new password must be a valid string.',
            'new_password.confirmed' => 'The new password confirmation does not match.',
            'new_password.different' => 'Your new password must be different from your current password.',

            'new_password.min' => 'The new password must contain at least 8 characters.',
            'new_password.mixed' => 'The new password must contain both uppercase and lowercase letters.',
            'new_password.numbers' => 'The new password must contain at least one number.',
        ];
    }
}
