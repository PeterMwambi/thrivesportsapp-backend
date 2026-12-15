<?php

namespace App\Modules\Groups;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GroupRequest extends FormRequest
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
        return [
            'school_id' => [
                'required',
                'integer',
                Rule::exists('schools', 'id')
                    ->whereNull('deleted_at'),
            ],

            'name' => [
                'required',
                'string',
                'min:2',
                'max:150',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'coach_ids' => [
                'sometimes',
                'array',
            ],

            'coach_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('coaches', 'id'),
            ],
        ];
    }

    /**
     * Custom validation error messages.
     */
    public function messages(): array
    {
        return [
            // School
            'school_id.required' => 'Please select a school.',
            'school_id.integer' => 'The selected school is invalid.',
            'school_id.exists' => 'The selected school does not exist or is no longer available.',

            // Group name
            'name.required' => 'Please enter the group name.',
            'name.string' => 'The group name must be a valid text value.',
            'name.min' => 'The group name must contain at least 2 characters.',
            'name.max' => 'The group name cannot exceed 150 characters.',

            // Description
            'description.string' => 'The group description must be a valid text value.',

            // Coaches
            'coach_ids.array' => 'The assigned coaches must be provided as a valid list.',
            'coach_ids.*.required' => 'Each selected coach must have a valid ID.',
            'coach_ids.*.integer' => 'Each selected coach ID must be a valid number.',
            'coach_ids.*.distinct' => 'A coach cannot be assigned to the same group more than once.',
            'coach_ids.*.exists' => 'One or more selected coaches do not exist or are no longer available.',
        ];
    }

    /**
     * Custom attribute names.
     */
    public function attributes(): array
    {
        return [
            'school_id' => 'school',
            'name' => 'group name',
            'description' => 'group description',
            'coach_ids' => 'assigned coaches',
            'coach_ids.*' => 'coach',
        ];
    }
}
