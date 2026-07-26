<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'product' => [
                'id' => $this->product?->id,
                'name' => $this->product?->name,
                'slug' => $this->product?->slug,
                'image_url' => $this->product?->image_url,
                'current_stock' => $this->product?->stock,
            ],

            'quantity' => (int) $this->quantity,
            'unit_price' => (float) $this->price,

            'formatted_unit_price' => '₹' . number_format(
                (float) $this->price,
                2
            ),

            'total' => round(
                (float) $this->price * (int) $this->quantity,
                2
            ),

            'formatted_total' => '₹' . number_format(
                (float) $this->price * (int) $this->quantity,
                2
            ),
        ];
    }
}