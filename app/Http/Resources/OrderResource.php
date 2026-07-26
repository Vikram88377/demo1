<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,

            'amounts' => [
                'subtotal' => (float) $this->subtotal,
                'discount' => (float) $this->discount,
                'tax' => (float) $this->tax,

                'shipping_charge' =>
                    (float) $this->shipping_charge,

                'total' => (float) $this->total,
                'currency' => 'INR',
            ],

            'status' => $this->status,
            'payment_status' => $this->payment_status,
            'payment_method' => $this->payment_method,

            'shipping_address' =>
                $this->shipping_address,

            'customer_note' =>
                $this->customer_note,

            'cancellation' => [
                'reason' =>
                    $this->cancellation_reason,

                'cancelled_at' =>
                    $this->cancelled_at?->toISOString(),
            ],

            'items' => OrderItemResource::collection(
                $this->whenLoaded('items')
            ),

            'placed_at' =>
                $this->placed_at?->toISOString(),

            'created_at' =>
                $this->created_at?->toISOString(),

            'updated_at' =>
                $this->updated_at?->toISOString(),
        ];
    }
}