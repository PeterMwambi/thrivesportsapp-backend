<?php

namespace App\Modules\RecycleBin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RecycleBinResource extends JsonResource
{
    /**
     * Transform the deleted record.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this['id'],
            'type' => $this['type'],
            'type_label' => $this['type_label'],
            'name' => $this['name'],
            'deleted_at' => $this['deleted_at'],
        ];
    }
}
