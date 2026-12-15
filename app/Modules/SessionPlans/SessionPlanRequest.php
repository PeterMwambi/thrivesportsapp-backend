<?php

namespace App\Modules\SessionPlans;

use App\Models\Group;
use App\Models\SessionPlan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SessionPlanRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $user = $this->user();

        if ($user?->isCoach()) {
            $this->merge([
                'coach_id' => $user->coach?->id,
            ]);
        }
    }

    public function authorize(): bool
    {
        // Authorization is handled by SessionPlanPolicy in the controller.
        return true;
    }

    public function rules(): array
    {
        $isCreating = $this->isMethod('POST');
        $user = $this->user();

        $required = $isCreating
            ? ['required']
            : ['sometimes', 'required'];

        $coachIdRules = $user?->isCoach()
            ? ['required', 'integer', 'exists:coaches,id']
            : [...$required, 'integer', 'exists:coaches,id'];

        return [
            'coach_id' => $coachIdRules,

            'group_id' => [
                ...$required,
                'integer',
                'exists:groups,id',
            ],

            'topic' => [
                ...$required,
                'string',
                'max:255',
            ],

            'category' => [
                ...$required,
                'string',
                'max:100',
            ],

            'objective' => [
                'nullable',
                'string',
                'max:5000',
            ],
            'session_date' => [
                'nullable',
                'date',
            ],

            'start_time' => [
                'nullable',
                'date_format:H:i',
            ],

            'end_time' => [
                'nullable',
                'date_format:H:i',
                'after:start_time',
            ],

            'duration_minutes' => [
                'nullable',
                'integer',
                'min:1',
                'max:65535',
            ],

            'location' => [
                'nullable',
                'string',
                'max:255',
            ],

            // Equipment is stored as a JSON object of equipment names
            // and their respective quantities.
            'equipment' => [
                'nullable',
                'array',
            ],

            'equipment.*' => [
                'nullable',
                'integer',
                'min:0',
            ],
            // Each activity contains a name, duration and tasks list.
            'activities' => [
                'nullable',
                'array',
            ],

            'activities.*' => [
                'required',
                'array:name,duration,tasks',
            ],

            'activities.*.name' => [
                'required',
                'string',
                'max:255',
            ],

            'activities.*.duration' => [
                'required',
                'string',
                'max:100',
            ],

            'activities.*.tasks' => [
                'required',
                'array',
                'min:1',
            ],

            'activities.*.tasks.*' => [
                'required',
                'string',
                'max:500',
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $data = $validator->getData();

                if (
                    $validator->errors()->has('coach_id') ||
                    $validator->errors()->has('group_id')
                ) {
                    return;
                }

                // Resolve the existing plan when updating.
                $routePlan = $this->route('session_plan');

                if (!$routePlan instanceof SessionPlan) {
                    $routeId = $this->route('id') ?? $routePlan;

                    $routePlan = is_numeric($routeId)
                        ? SessionPlan::find($routeId)
                        : null;
                }

                $groupId = $data['group_id']
                    ?? $routePlan?->group_id;

                $coachId = $data['coach_id']
                    ?? $routePlan?->coach_id;

                if (!$groupId || !$coachId) {
                    return;
                }

                $group = Group::find($groupId);

                if (!$group) {
                    return;
                }

                // Ensure the selected school belongs to the selected group.
                $schoolId = $data['school_id'] ?? null;

                if (
                    $schoolId !== null &&
                    (int) $schoolId !== (int) $group->school_id
                ) {
                    $validator->errors()->add(
                        'school_id',
                        'The selected school does not belong to the selected group.'
                    );
                }

                // Ensure the coach is assigned to the selected group.
                $isAssigned = $group->coaches()
                    ->whereKey($coachId)
                    ->exists();

                if (!$isAssigned) {
                    $field = $this->user()?->isCoach()
                        ? 'group_id'
                        : 'coach_id';

                    $validator->errors()->add(
                        $field,
                        'The selected coach is not assigned to the selected group.'
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'coach_id.required' => 'Please select a coach.',
            'coach_id.exists' => 'The selected coach does not exist.',

            'group_id.required' => 'Please select a group.',
            'group_id.exists' => 'The selected group does not exist.',

            'activities.*.name.required' => 'Each activity must have a name.',
            'activities.*.duration.required' => 'Each activity must have a duration.',
            'activities.*.tasks.required' => 'Each activity must have a tasks list.',
            'activities.*.tasks.min' => 'Each activity must have at least one task.',
            'activities.*.tasks.*.required' => 'Activity tasks cannot be empty.',

            'equipment.*.integer' => 'Equipment quantities must be whole numbers.',
            'equipment.*.min' => 'Equipment quantities cannot be negative.',

            'end_time.after' => 'The end time must be later than the start time.',
        ];
    }

    public function attributes(): array
    {
        return [
            'coach_id' => 'coach',
            'group_id' => 'group',
            'session_date' => 'session date',
            'start_time' => 'start time',
            'end_time' => 'end time',
            'duration_minutes' => 'duration',
            'activities.*.name' => 'activity name',
            'activities.*.duration' => 'activity duration',
            'activities.*.tasks' => 'activity tasks',
        ];
    }
}
