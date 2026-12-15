<?php

namespace App\Modules\Coaches;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CoachResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'firstname' => $this->firstname,
            'lastname' => $this->lastname,
            'fullname' => trim("{$this->firstname} {$this->lastname}"),

            'email' => $this->user?->email,

            'phone_number' => $this->phone_number,
            'gender' => $this->gender,

            'groups' => $this->whenLoaded(
                'groups',
                fn() => $this->groups->map(fn($group) => [
                    'id' => $group->id,
                    'name' => $group->name,
                    'school' => $group->school?->name,
                ])->values()
            ),

            'groups_count' => $this->groups_count ?? 0,

            'date_created' => $this->created_at,
            'last_updated' => $this->updated_at,
        ];
    }
}
