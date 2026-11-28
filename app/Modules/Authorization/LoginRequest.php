<?php

namespace App\Modules\Authorization;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Validator;

class LoginRequest extends FormRequest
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
                'email',
            ],
            'password' => [
                'required',
                'string',
            ],
            'remember' => [
                'sometimes',
                'boolean',
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $user = User::where('email', $this->input('email'))
                    ->first();

                if (!$user || !Hash::check($this->input('password'), $user->password)) {
                    $validator->errors()->add(
                        'email',
                        'The provided credentials are incorrect.'
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Please enter a valid email address.',

            'password.required' => 'Please enter your password.',
            'password.string' => 'The password must be a valid string.',

            'remember.boolean' => 'The remember me field must be true or false.',
        ];
    }
}
