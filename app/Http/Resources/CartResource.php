<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $subtotal = $this->items->sum(function ($item) {
            return (float) $item->price * (int) $item->quantity;
        });

        $totalQuantity = $this->items->sum('quantity');

        return [
            'id' => $this->id,
            'status' => $this->status,

            'items' => CartItemResource::collection(
                $this->whenLoaded('items')
            ),

            'summary' => [
                'items_count' => $this->items->count(),
                'total_quantity' => (int) $totalQuantity,
                'subtotal' => round($subtotal, 2),
                'formatted_subtotal' => '₹' . number_format(
                    $subtotal,
                    2
                ),
            ],

            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}