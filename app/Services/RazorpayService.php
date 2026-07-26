<?php

namespace App\Services;

use App\Exceptions\PaymentException;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Razorpay\Api\Api;
use Razorpay\Api\Errors\SignatureVerificationError;
use Throwable;

class RazorpayService
{
    private Api $api;

    private string $keyId;

    private string $keySecret;

    public function __construct(
        private readonly AuditService $auditService
    ) {
        $this->keyId = (string) config(
            'services.razorpay.key_id'
        );

        $this->keySecret = (string) config(
            'services.razorpay.key_secret'
        );

        if (
            blank($this->keyId)
            || blank($this->keySecret)
        ) {
            throw new PaymentException(
                'Razorpay API keys are not configured.'
            );
        }

        $this->api = new Api(
            $this->keyId,
            $this->keySecret
        );
    }

    /**
     * Create or reuse Razorpay order.
     */
    public function createPaymentOrder(
        Order $order
    ): array {
        if ($order->payment_status === Order::PAYMENT_PAID) {
            throw new PaymentException(
                'This order is already paid.'
            );
        }

        if ($order->status === Order::STATUS_CANCELLED) {
            throw new PaymentException(
                'Payment cannot be created for a cancelled order.'
            );
        }

        /*
         * Existing unpaid Razorpay order reuse karenge.
         */
        $existingPayment = Payment::query()
            ->where('order_id', $order->id)
            ->whereIn('status', [
                Payment::STATUS_CREATED,
                Payment::STATUS_PENDING,
            ])
            ->whereNotNull('razorpay_order_id')
            ->latest()
            ->first();

        if ($existingPayment) {
            return $this->buildCheckoutData(
                $order,
                $existingPayment
            );
        }

        try {
            /*
             * Razorpay amount currency subunit:
             * ₹100 = 10000 paise.
             */
            $amountInPaise = (int) round(
                (float) $order->total * 100
            );

            if ($amountInPaise < 100) {
                throw new PaymentException(
                    'Payment amount must be at least ₹1.'
                );
            }

            /*
             * Official Razorpay Orders API call.
             */
            $razorpayOrder = $this->api->order->create([
                'receipt' => substr(
                    $order->order_number,
                    0,
                    40
                ),

                'amount' => $amountInPaise,
                'currency' => 'INR',

                'notes' => [
                    'local_order_id' =>
                        (string) $order->id,

                    'order_number' =>
                        $order->order_number,

                    'user_id' =>
                        (string) $order->user_id,
                ],
            ]);

            $razorpayResponse =
                $razorpayOrder->toArray();

            $payment = Payment::create([
                'order_id' => $order->id,

                'razorpay_order_id' =>
                    $razorpayResponse['id'],

                'amount' => $order->total,

                'status' =>
                    Payment::STATUS_CREATED,

                'payment_method' =>
                    'razorpay',

                'raw_response' =>
                    $razorpayResponse,
            ]);

            return $this->buildCheckoutData(
                $order,
                $payment
            );
        } catch (PaymentException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            throw new PaymentException(
                'Unable to create Razorpay payment order.'
            );
        }
    }

    /**
     * Verify payment signature and gateway payment status.
     */
    public function verifyPayment(
        Order $order,
        array $data
    ): Payment {
        return DB::transaction(
            function () use ($order, $data) {
                $payment = Payment::query()
                    ->where('order_id', $order->id)
                    ->where(
                        'razorpay_order_id',
                        $data['razorpay_order_id']
                    )
                    ->lockForUpdate()
                    ->first();

                if (! $payment) {
                    throw new PaymentException(
                        'Payment record not found.'
                    );
                }

                /*
                 * Duplicate verification idempotency.
                 */
                if (
                    $payment->status
                    === Payment::STATUS_PAID
                ) {
                    return $payment;
                }

                if (
                    ! hash_equals(
                        $payment->razorpay_order_id,
                        $data['razorpay_order_id']
                    )
                ) {
                    throw new PaymentException(
                        'Razorpay order ID does not match.'
                    );
                }

                try {
                    /*
                     * Mandatory server-side signature verification.
                     */
                    $this->api
                        ->utility
                        ->verifyPaymentSignature([
                            'razorpay_order_id' =>
                                $payment->razorpay_order_id,

                            'razorpay_payment_id' =>
                                $data['razorpay_payment_id'],

                            'razorpay_signature' =>
                                $data['razorpay_signature'],
                        ]);
                } catch (
                    SignatureVerificationError $exception
                ) {
                    $payment->update([
                        'status' =>
                            Payment::STATUS_FAILED,

                        'failure_reason' =>
                            'Invalid Razorpay signature.',
                    ]);

                    $this->auditService->log(
                        AuditLog::PAYMENT_FAILED,
                        $payment,
                        $order->user_id,
                        null,
                        [
                            'reason' =>
                                'Invalid Razorpay signature.',
                        ]
                    );

                    throw new PaymentException(
                        'Payment signature verification failed.'
                    );
                }

                /*
                 * Fetch actual payment from Razorpay.
                 */
                $gatewayPayment = $this->api
                    ->payment
                    ->fetch(
                        $data['razorpay_payment_id']
                    );

                $gatewayResponse =
                    $gatewayPayment->toArray();

                $expectedAmount = (int) round(
                    (float) $order->total * 100
                );

                if (
                    (int) $gatewayResponse['amount']
                    !== $expectedAmount
                ) {
                    throw new PaymentException(
                        'Payment amount does not match the order total.'
                    );
                }

                if (
                    ($gatewayResponse['currency'] ?? null)
                    !== 'INR'
                ) {
                    throw new PaymentException(
                        'Invalid payment currency.'
                    );
                }

                $gatewayStatus =
                    $gatewayResponse['status'] ?? null;

                /*
                 * Only captured payment ko paid mark karenge.
                 */
                if ($gatewayStatus !== 'captured') {
                    $payment->update([
                        'razorpay_payment_id' =>
                            $data['razorpay_payment_id'],

                        'razorpay_signature' =>
                            $data['razorpay_signature'],

                        'status' =>
                            Payment::STATUS_PENDING,

                        'raw_response' =>
                            $gatewayResponse,

                        'failure_reason' =>
                            "Payment status is {$gatewayStatus}.",
                    ]);

                    return $payment->refresh();
                }

                $payment->update([
                    'razorpay_payment_id' =>
                        $data['razorpay_payment_id'],

                    'razorpay_signature' =>
                        $data['razorpay_signature'],

                    'status' =>
                        Payment::STATUS_PAID,

                    'raw_response' =>
                        $gatewayResponse,

                    'failure_reason' =>
                        null,
                ]);

                $oldOrderValues = [
                    'status' =>
                        $order->status,

                    'payment_status' =>
                        $order->payment_status,
                ];

                $order->update([
                    'status' =>
                        Order::STATUS_CONFIRMED,

                    'payment_status' =>
                        Order::PAYMENT_PAID,
                ]);

                $this->auditService->log(
                    AuditLog::PAYMENT_SUCCESS,
                    $payment,
                    $order->user_id,
                    $oldOrderValues,
                    [
                        'order_status' =>
                            $order->status,

                        'payment_status' =>
                            $order->payment_status,

                        'razorpay_payment_id' =>
                            $payment->razorpay_payment_id,

                        'amount' =>
                            $payment->amount,
                    ]
                );

                return $payment->refresh();
            },
            attempts: 3
        );
    }

    /**
     * Razorpay Checkout frontend payload.
     */
    private function buildCheckoutData(
        Order $order,
        Payment $payment
    ): array {
        $address =
            $order->shipping_address ?? [];

        return [
            'key' => $this->keyId,

            'payment_id' =>
                $payment->id,

            'razorpay_order_id' =>
                $payment->razorpay_order_id,

            'amount' => (int) round(
                (float) $payment->amount * 100
            ),

            'currency' => 'INR',

            'name' => 'MiniCommerce',

            'description' =>
                "Payment for {$order->order_number}",

            'prefill' => [
                'name' =>
                    $address['full_name']
                    ?? $order->user?->name,

                'email' =>
                    $order->user?->email,

                'contact' =>
                    $address['phone'] ?? null,
            ],

            'notes' => [
                'local_order_id' =>
                    (string) $order->id,

                'order_number' =>
                    $order->order_number,
            ],

            'theme' => [
                'color' => '#0d6efd',
            ],
        ];
    }
}