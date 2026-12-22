<?php

namespace App\Modules\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $isCoach = $this->user()?->isCoach() ?? false;

        return [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            'email' => [
                'sometimes',
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->user()?->id),
            ],

            'firstname' => [
                'sometimes',
                Rule::prohibitedIf(! $isCoach),
                'required',
                'string',
                'max:255',
            ],

            'lastname' => [
                'sometimes',
                Rule::prohibitedIf(! $isCoach),
                'required',
                'string',
                'max:255',
            ],

            'phone_number' => [
                'sometimes',
                Rule::prohibitedIf(! $isCoach),
                'nullable',
                'string',
                'max:30',
            ],

            'gender' => [
                'sometimes',
                Rule::prohibitedIf(! $isCoach),
                'nullable',
                'string',
                'max:20',
            ],

            'image' => [
                'sometimes',
                'nullable',
                Rule::prohibitedIf(fn() => $this->boolean('remove_image')),
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],

            'remove_image' => [
                'sometimes',
                'boolean',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Please enter your name.',
            'name.max' => 'Your name must not exceed 255 characters.',

            'email.required' => 'Please enter your email address.',
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'This email address is already in use.',

            'firstname.required' => 'Please enter your first name.',
            'lastname.required' => 'Please enter your last name.',

            'firstname.prohibited' => 'This field is only available to coaches.',
            'lastname.prohibited' => 'This field is only available to coaches.',
            'phone_number.prohibited' => 'This field is only available to coaches.',
            'gender.prohibited' => 'This field is only available to coaches.',

            'image.image' => 'Please upload a valid image.',
            'image.mimes' => 'The profile image must be JPG, JPEG, PNG or WEBP.',
            'image.max' => 'The profile image must not exceed 5 MB.',
        ];
    }
}
