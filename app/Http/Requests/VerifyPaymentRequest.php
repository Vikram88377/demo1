<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VerifyPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $order = $this->route('order');

        return $this->user()
            && $order
            && (int) $order->user_id
                === (int) $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'razorpay_order_id' => [
                'required',
                'string',
                'max:100',
            ],

            'razorpay_payment_id' => [
                'required',
                'string',
                'max:100',
            ],

            'razorpay_signature' => [
                'required',
                'string',
                'max:255',
            ],
        ];
    }
}