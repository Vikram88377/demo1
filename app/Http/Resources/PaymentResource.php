<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,

            'razorpay_order_id' =>
                $this->razorpay_order_id,

            'razorpay_payment_id' =>
                $this->razorpay_payment_id,

            'amount' => (float) $this->amount,
            'currency' => 'INR',
            'status' => $this->status,

            'payment_method' =>
                $this->payment_method,

            'failure_reason' =>
                $this->failure_reason,

            'created_at' =>
                $this->created_at?->toISOString(),

            'updated_at' =>
                $this->updated_at?->toISOString(),
        ];
    }
}