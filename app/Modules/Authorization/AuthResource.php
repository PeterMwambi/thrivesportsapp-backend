<?php

namespace App\Modules\Authorization;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Support\ImageStorage;

class AuthResource extends JsonResource
{
    /**
     * Transform the authenticated user into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'image_url' => ImageStorage::url($this->image_url),

            'coach' => $this->whenLoaded('coach', function () {
                return $this->coach ? [
                    'id' => $this->coach->id,
                    'firstname' => $this->coach->firstname,
                    'lastname' => $this->coach->lastname,
                    'phone_number' => $this->coach->phone_number,
                    'gender' => $this->coach->gender,
                ] : null;
            }),

            'must_change_password' => $this->must_change_password,
            'email_verified_at' => $this->email_verified_at,
        ];
    }
}
