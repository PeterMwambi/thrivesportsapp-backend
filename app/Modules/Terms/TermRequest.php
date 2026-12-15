<?php

namespace App\Modules\Terms;

use App\Models\Term;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TermRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }


    public function rules(): array
    {
        $isCreating = $this->isMethod('POST');
        $term = $this->resolveTerm();

        $required = $isCreating
            ? ['required']
            : ['sometimes', 'required'];

        $year = $this->input('year', $term?->year);

        return [
            'name' => [
                ...$required,
                'string',
                'min:2',
                'max:100',
                Rule::unique('terms', 'name')
                    ->where('year', $year)
                    ->ignore($term?->id),
            ],

            'year' => [
                ...$required,
                'integer',
                'min:2000',
                'max:9999',
            ],

            'start_date' => [
                ...$required,
                'date',
            ],

            'end_date' => [
                ...$required,
                'date',
            ],

            'description' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'status' => [
                ...$required,
                'string',
                Rule::in(['upcoming', 'active', 'completed']),
            ],
        ];
    }

    private function resolveTerm(): ?Term
    {
        $routeValue = $this->route('term')
            ?? $this->route('id');

        if ($routeValue instanceof Term) {
            return $routeValue;
        }

        if (is_numeric($routeValue)) {
            return Term::query()->find((int) $routeValue);
        }

        return null;
    }


    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (
                    $validator->errors()->has('start_date') ||
                    $validator->errors()->has('end_date')
                ) {
                    return;
                }

                $term = $this->isMethod('POST')
                    ? null
                    : $this->resolveTerm();

                $startDate = $this->input(
                    'start_date',
                    $term?->start_date?->format('Y-m-d')
                );

                $endDate = $this->input(
                    'end_date',
                    $term?->end_date?->format('Y-m-d')
                );

                if (
                    $startDate &&
                    $endDate &&
                    strtotime($endDate) <= strtotime($startDate)
                ) {
                    $validator->errors()->add(
                        'end_date',
                        'The end date must be after the start date.'
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Please enter the term name.',
            'name.min' => 'The term name must contain at least 2 characters.',
            'name.max' => 'The term name cannot exceed 100 characters.',
            'name.unique' => 'A term with this name already exists for the selected year.',

            'year.required' => 'Please enter the academic year.',
            'year.integer' => 'The year must be a valid number.',
            'year.min' => 'The year must be 2000 or later.',
            'year.max' => 'The year cannot exceed 9999.',

            'start_date.required' => 'Please select the term start date.',
            'start_date.date' => 'Please provide a valid start date.',

            'end_date.required' => 'Please select the term end date.',
            'end_date.date' => 'Please provide a valid end date.',
            'end_date.after' => 'The end date must be after the start date.',

            'description.max' => 'The description cannot exceed 5000 characters.',

            'status.required' => 'Please select the term status.',
            'status.in' => 'The selected term status is invalid.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'term name',
            'year' => 'year',
            'start_date' => 'start date',
            'end_date' => 'end date',
            'description' => 'description',
            'status' => 'status',
        ];
    }
}
