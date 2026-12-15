<?php

namespace App\Modules\Terms;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TermResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'name' => $this->name,
            'year' => $this->year,

            'start_date' => $this->start_date?->format('Y-m-d'),
            'end_date' => $this->end_date?->format('Y-m-d'),

            'description' => $this->description,
            'status' => $this->status,

            'attendance_lists_count' => $this->whenCounted('attendanceLists'),

            'attendance_lists' => $this->whenLoaded(
                'attendanceLists',
                fn() => $this->attendanceLists->map(fn($list) => [
                    'id' => $list->id,
                    'name' => $list->name,
                    'description' => $list->description,
                    'group_id' => $list->group_id,
                    'created_by' => $list->created_by,

                    'group' => $list->relationLoaded('group')
                        ? [
                            'id' => $list->group?->id,
                            'name' => $list->group?->name,
                        ]
                        : null,

                    'created_at' => $list->created_at?->toISOString(),
                ])->values()
            ),

            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
