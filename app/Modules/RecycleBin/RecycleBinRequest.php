<?php

namespace App\Modules\RecycleBin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecycleBinRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdministrator() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'search' => [
                'nullable',
                'string',
                'max:255',
            ],

            'type' => [
                'nullable',
                'string',
                Rule::in([
                    'schools',
                    'students',
                    'coaches',
                    'groups',
                    'session-plans',
                    'attendance-lists',
                    'attendance-sessions',
                    'terms',
                ]),
            ],

            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],

            'page' => [
                'nullable',
                'integer',
                'min:1',
            ],
        ];
    }

    /**
     * Custom validation error messages.
     */
    public function messages(): array
    {
        return [
            'search.string' => 'The search term must be valid text.',
            'search.max' => 'The search term cannot exceed 255 characters.',
            'type.in' => 'The selected resource type is invalid.',
            'per_page.integer' => 'The page size must be a valid number.',
            'per_page.min' => 'The page size must be at least 1.',
            'per_page.max' => 'The page size cannot exceed 100.',
            'page.integer' => 'The page number must be a valid number.',
            'page.min' => 'The page number must be at least 1.',
        ];
    }
}
