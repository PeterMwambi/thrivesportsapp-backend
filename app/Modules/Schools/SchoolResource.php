<?php

namespace App\Modules\Schools;

use App\Modules\Groups\GroupResource;
use App\Modules\Coaches\CoachResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SchoolResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,

            'groups_count' => $this->groups_count ?? 0,
            'students_count' => $this->students_count ?? 0,
            'coaches_count' => $this->coaches_count ?? 0,

            'groups' => GroupResource::collection(
                $this->whenLoaded('groups')
            ),

            'coaches' => CoachResource::collection(
                $this->whenLoaded('coaches')
            ),

            'date_created' => $this->created_at?->toIsoString(),
            'last_updated' => $this->updated_at?->toIsoString(),
        ];
    }
}
