<?php

namespace App\Modules\Schools;

use App\Models\School;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SchoolRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $school = $this->route('school');

        $schoolId = $school instanceof School
            ? $school->id
            : $school;

        return [
            'name' => [
                'required',
                'string',
                'min:2',
                'max:255',
            ],

            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('schools', 'email')
                    ->whereNull('deleted_at')
                    ->ignore($schoolId),
            ],

            'phone' => [
                'nullable',
                'string',
                'max:30',
            ],
        ];
    }

    /**
     * Custom validation error messages.
     */
    public function messages(): array
    {
        return [
            // School name
            'name.required' => 'Please enter the school name.',
            'name.string' => 'The school name must be a valid text value.',
            'name.min' => 'The school name must contain at least 2 characters.',
            'name.max' => 'The school name cannot exceed 255 characters.',

            // Email
            'email.email' => 'Please enter a valid email address.',
            'email.max' => 'The email address cannot exceed 255 characters.',
            'email.unique' => 'This email address is already registered to another school.',

            // Phone
            'phone.string' => 'The phone number must be a valid text value.',
            'phone.max' => 'The phone number cannot exceed 30 characters.',
        ];
    }

    /**
     * Custom attribute names.
     */
    public function attributes(): array
    {
        return [
            'name' => 'school name',
            'email' => 'email address',
            'phone' => 'phone number',
        ];
    }
}
