<?php

namespace App\Modules\AttendanceLists;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttendanceListRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');

        return [
            'term_id' => [
                $isUpdate ? 'sometimes' : 'required',
                'required',
                'integer',
                Rule::exists('terms', 'id')
                    ->whereNull('deleted_at'),
            ],

            'group_id' => [
                $isUpdate ? 'sometimes' : 'required',
                'required',
                'integer',
                Rule::exists('groups', 'id')
                    ->whereNull('deleted_at'),
            ],

            'name' => [
                $isUpdate ? 'sometimes' : 'required',
                'required',
                'string',
                'min:2',
                'max:255',
            ],

            'description' => [
                'sometimes',
                'nullable',
                'string',
                'max:5000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'term_id.required' => 'Please select a term.',
            'term_id.exists' => 'The selected term is invalid or unavailable.',

            'group_id.required' => 'Please select a group.',
            'group_id.exists' => 'The selected group is invalid or unavailable.',

            'name.required' => 'Please enter an attendance list name.',
            'name.min' => 'The attendance list name must contain at least 2 characters.',
            'name.max' => 'The attendance list name cannot exceed 255 characters.',

            'description.max' => 'The description cannot exceed 5000 characters.',
        ];
    }

    public function attributes(): array
    {
        return [
            'term_id' => 'term',
            'group_id' => 'group',
            'name' => 'attendance list name',
            'description' => 'description',
        ];
    }
}
