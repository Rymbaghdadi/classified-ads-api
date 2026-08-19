<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'price' => (float) $this->price,
            'status' => $this->status,
            'category' => [
                'id' => $this->category->id,
                'name' => $this->category->name,
            ],
            'fields' => $this->fieldValues->groupBy('categoryField.attribute')->map(function ($group) {
                $values = $group->pluck('value');
                return $values->count() > 1 ? $values->values() : $values->first();
            }),
            'created_at' => $this->created_at,
        ];
    }
}