<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        /*
         * API mein Idempotency-Key header se key le sakte hain.
         * Web form mein hidden input se milegi.
         */
        if (! $this->input('idempotency_key')) {
            $this->merge([
                'idempotency_key' =>
                    $this->header('Idempotency-Key'),
            ]);
        }
    }

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $userId = $this->user()?->id;

        return [
            'address_id' => [
                'required',
                'integer',
                Rule::exists('addresses', 'id')
                    ->where(
                        fn ($query) => $query
                            ->where('user_id', $userId)
                    ),
            ],

            'payment_method' => [
                'required',
                Rule::in(['razorpay']),
            ],

            // 'coupon_code' => [
            //     'nullable',
            //     'string',
            //     'max:50',
            // ],

            'customer_note' => [
                'nullable',
                'string',
                'max:500',
            ],

         
            'idempotency_key' => [
                'required',
                'string',
                'max:100',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'address_id.required' =>
                'Please select a delivery address.',

            'address_id.exists' =>
                'The selected delivery address is invalid.',

            'payment_method.required' =>
                'Please select a payment method.',

            'idempotency_key.required' =>
                'Idempotency key is required.',
        ];
    }
}