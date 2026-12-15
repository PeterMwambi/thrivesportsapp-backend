<?php

namespace App\Modules\Students;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentResource extends JsonResource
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

            // Student details
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'gender' => $this->gender,
            'grade' => $this->grade,
            'date_of_birth' => $this->date_of_birth?->toDateString(),

            // School
            'school' => [
                'id' => $this->whenLoaded('school', fn() => $this->school?->id),
                'name' => $this->whenLoaded('school', fn() => $this->school?->name),
            ],

            // Group
            'group' => [
                'id' => $this->whenLoaded('group', fn() => $this->group?->id),
                'name' => $this->whenLoaded('group', fn() => $this->group?->name),
            ],

            // Timestamps
            'date_created' => $this->created_at?->toIsoString(),
            'last_updated' => $this->updated_at?->toIsoString(),
        ];
    }
}
