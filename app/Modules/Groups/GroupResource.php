<?php

namespace App\Modules\Groups;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GroupResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            // Group details
            'name' => $this->name,
            'description' => $this->description,

            // School
            'school' => [
                'id' => $this->whenLoaded('school', fn() => $this->school?->id),
                'name' => $this->whenLoaded('school', fn() => $this->school?->name),
            ],

            // Assigned coaches
            'coaches' => $this->whenLoaded(
                'coaches',
                fn() => $this->coaches->map(fn($coach) => [
                    'id' => $coach->id,
                    'firstname' => $coach->firstname,
                    'lastname' => $coach->lastname,
                    'email' => $coach->user?->email,
                    'phone_number' => $coach->phone_number,
                    'gender' => $coach->gender,
                ])->values()
            ),

            'students' => $this->whenLoaded(
                'students',
                fn() => $this->students->map(fn($student) => [
                    'id' => $student->id,
                    'first_name' => $student->first_name,
                    'last_name' => $student->last_name,
                    'gender' => $student->gender,
                    'date_of_birth' => $student->date_of_birth?->toDateString(),
                ])->values()
            ),

            // Students
            'students_count' => $this->students_count ?? 0,

            // Timestamps
            'date_created' => $this->created_at?->toIsoString(),
            'last_updated' => $this->updated_at?->toIsoString(),
        ];
    }
}
