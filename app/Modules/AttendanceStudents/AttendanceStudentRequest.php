<?php

namespace App\Modules\AttendanceStudents;

use App\Models\AttendanceList;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AttendanceStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'attendance_list_id' => [
                'required',
                'integer',
                Rule::exists('attendance_lists', 'id')
                    ->whereNull('deleted_at'),
            ],

            'date' => [
                'required',
                'date',
            ],

            // An empty array is valid: it means all students are absent.
            'present_student_ids' => [
                'present',
                'array',
            ],

            'present_student_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('students', 'id')
                    ->whereNull('deleted_at'),
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (
                    $validator->errors()->has('attendance_list_id') ||
                    $validator->errors()->has('date')
                ) {
                    return;
                }

                $attendanceList = AttendanceList::with('term', 'group')
                    ->find($this->integer('attendance_list_id'));

                if (! $attendanceList || ! $attendanceList->term) {
                    return;
                }

                $date = $this->date('date');

                if ($date) {
                    $termStartDate = $attendanceList->term->start_date;
                    $termEndDate = $attendanceList->term->end_date;

                    if (
                        $date->lt($termStartDate) ||
                        $date->gt($termEndDate)
                    ) {
                        $validator->errors()->add(
                            'date',
                            'The attendance date must be within the selected term dates ('
                                . $termStartDate->format('d M Y')
                                . ' - '
                                . $termEndDate->format('d M Y')
                                . ').'
                        );
                    }
                }

                // Every submitted Present student must belong to this list's group.
                $studentIds = $this->input('present_student_ids', []);

                if (empty($studentIds)) {
                    return;
                }

                $validStudentCount = $attendanceList->group
                    ->students()
                    ->whereIn('students.id', $studentIds)
                    ->count();

                if ($validStudentCount !== count(array_unique($studentIds))) {
                    $validator->errors()->add(
                        'present_student_ids',
                        'One or more selected students do not belong to the attendance list group.'
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'attendance_list_id.required' => 'Please select an attendance list.',
            'attendance_list_id.exists' => 'The selected attendance list does not exist.',

            'date.required' => 'Please select an attendance date.',
            'date.date' => 'Please provide a valid attendance date.',

            'present_student_ids.present' => 'The Present students field must be submitted.',
            'present_student_ids.array' => 'The Present students must be submitted as a list.',

            'present_student_ids.*.integer' => 'Each selected student must be valid.',
            'present_student_ids.*.distinct' => 'A student cannot be selected more than once.',
            'present_student_ids.*.exists' => 'One or more selected students do not exist.',
        ];
    }
}
