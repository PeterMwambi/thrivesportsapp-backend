<?php

namespace App\Modules\Students;

use App\Models\Student;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'first_name' => trim((string) $this->input('first_name')),
            'last_name' => trim((string) $this->input('last_name')),
        ]);
    }

    public function rules(): array
    {
        $student = $this->route('student');

        $studentId = $student instanceof Student
            ? $student->id
            : $student;

        return [
            'school_id' => [
                'required',
                'integer',
                Rule::exists('schools', 'id')
                    ->whereNull('deleted_at'),
            ],

            'group_id' => [
                'required',
                'integer',
                Rule::exists('groups', 'id')
                    ->whereNull('deleted_at')
                    ->where('school_id', $this->input('school_id')),
            ],

            'first_name' => [
                'required',
                'string',
                'min:2',
                'max:100',
                Rule::unique('students', 'first_name')
                    ->where(fn($query) => $query
                        ->where('last_name', $this->input('last_name'))
                        ->where('school_id', $this->input('school_id'))
                        ->where('group_id', $this->input('group_id'))
                        ->where('date_of_birth', $this->input('date_of_birth'))
                        ->whereNull('deleted_at'))
                    ->ignore($studentId),
            ],

            'last_name' => [
                'required',
                'string',
                'min:2',
                'max:100',
            ],

            'gender' => [
                'nullable',
                'string',
                'in:Male,Female',
            ],

            'grade' => [
                'nullable',
                'string',
                'max:50',
            ],

            'date_of_birth' => [
                'nullable',
                'date',
                'before_or_equal:today',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'school_id.required' => 'Please select a school.',
            'school_id.integer' => 'The selected school is invalid.',
            'school_id.exists' => 'The selected school does not exist or is no longer available.',

            'group_id.required' => 'Please select a group.',
            'group_id.integer' => 'The selected group is invalid.',
            'group_id.exists' => 'The selected group does not exist, is no longer available, or does not belong to the selected school.',

            'first_name.required' => 'Please enter the student\'s first name.',
            'first_name.string' => 'The first name must be a valid text value.',
            'first_name.min' => 'The first name must contain at least 2 characters.',
            'first_name.max' => 'The first name cannot exceed 100 characters.',
            'first_name.unique' => 'This student is already registered in the selected school and group.',

            'last_name.required' => 'Please enter the student\'s last name.',
            'last_name.string' => 'The last name must be a valid text value.',
            'last_name.min' => 'The last name must contain at least 2 characters.',
            'last_name.max' => 'The last name cannot exceed 100 characters.',

            'gender.string' => 'The selected gender is invalid.',
            'gender.in' => 'Please select Male or Female.',

            'grade.string' => 'The grade must be a valid text value.',
            'grade.max' => 'The grade cannot exceed 50 characters.',

            'date_of_birth.date' => 'Please enter a valid date of birth.',
            'date_of_birth.before_or_equal' => 'The date of birth cannot be in the future.',
        ];
    }

    public function attributes(): array
    {
        return [
            'school_id' => 'school',
            'group_id' => 'group',
            'first_name' => 'first name',
            'last_name' => 'last name',
            'gender' => 'gender',
            'grade' => 'grade',
            'date_of_birth' => 'date of birth',
        ];
    }
}
