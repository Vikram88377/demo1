<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'price' => (float) $this->price,
            'formatted_price' => '₹' . number_format(
                (float) $this->price,
                2
            ),
            'stock' => (int) $this->stock,
            'is_available' => $this->stock > 0,
            'image' => $this->image,
            'image_url' => $this->image_url,
            'status' => (bool) $this->status,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}