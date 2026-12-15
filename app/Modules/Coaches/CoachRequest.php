<?php

namespace App\Modules\Coaches;

use App\Models\Coach;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CoachRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->resolveCoachUserId();

        return [
            'firstname' => [
                'required',
                'string',
                'min:2',
                'max:100',
            ],

            'lastname' => [
                'required',
                'string',
                'min:2',
                'max:100',
            ],

            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],

            'phone_number' => [
                'nullable',
                'string',
                'max:30',
            ],

            'gender' => [
                'nullable',
                'string',
                'max:20',
            ],
        ];
    }

    /**
     * Resolve the user ID associated with the coach being updated.
     */
    private function resolveCoachUserId(): ?int
    {
        // Support both {coach} and {id}.
        $routeValue = $this->route('coach')
            ?? $this->route('id');

        if ($routeValue instanceof Coach) {
            return $routeValue->user_id
                ? (int) $routeValue->user_id
                : null;
        }

        // If the route provides a coach ID, resolve its user ID.
        if (is_numeric($routeValue)) {
            return Coach::query()
                ->whereKey((int) $routeValue)
                ->value('user_id');
        }

        return null;
    }

    public function messages(): array
    {
        return [
            'firstname.required' => 'The coach first name is required.',
            'firstname.min' => 'The coach first name must contain at least 2 characters.',
            'firstname.max' => 'The coach first name cannot exceed 100 characters.',

            'lastname.required' => 'The coach last name is required.',
            'lastname.min' => 'The coach last name must contain at least 2 characters.',
            'lastname.max' => 'The coach last name cannot exceed 100 characters.',

            'email.required' => 'The coach email address is required.',
            'email.email' => 'Please provide a valid email address.',
            'email.max' => 'The email address cannot exceed 255 characters.',
            'email.unique' => 'An account with this email address already exists.',

            'phone_number.max' => 'The phone number cannot exceed 30 characters.',
            'gender.max' => 'The gender value cannot exceed 20 characters.',
        ];
    }

    public function attributes(): array
    {
        return [
            'firstname' => 'first name',
            'lastname' => 'last name',
            'email' => 'email address',
            'phone_number' => 'phone number',
            'gender' => 'gender',
        ];
    }
}
