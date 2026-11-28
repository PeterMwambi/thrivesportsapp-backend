<?php

namespace App\Modules\Authorization;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
            ],

            'token' => [
                'required',
                'string',
            ],

            'new_password' => [
                'required',
                'string',
                'confirmed',
                Password::min(8)->mixedCase()->numbers(),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'The email address is required.',
            'email.email' => 'Please enter a valid email address.',

            'token.required' => 'The password reset token is missing.',

            'new_password.required' => 'Please enter your new password.',
            'new_password.confirmed' => 'The new password confirmation does not match.',
            'new_password.min' => 'The new password must contain at least 8 characters.',
            'new_password.mixed' => 'The new password must contain both uppercase and lowercase letters.',
            'new_password.numbers' => 'The new password must contain at least one number.',
        ];
    }
}
