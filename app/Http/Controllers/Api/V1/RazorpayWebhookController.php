<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RazorpayWebhookEvent;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Razorpay\Api\Api;
use Razorpay\Api\Errors\SignatureVerificationError;
use Throwable;

class RazorpayWebhookController extends Controller
{
    public function handle(
        Request $request,
        AuditService $auditService
    ): JsonResponse {
        $rawPayload = $request->getContent();

        $signature = (string) $request->header(
            'X-Razorpay-Signature'
        );

        $eventId = (string) $request->header(
            'X-Razorpay-Event-Id'
        );

        $webhookSecret = (string) config(
            'services.razorpay.webhook_secret'
        );

        if (
            blank($signature)
            || blank($webhookSecret)
        ) {
            return response()->json([
                'success' => false,
                'message' =>
                    'Webhook signature or secret is missing.',
            ], 400);
        }

        try {
            /*
             * Raw request body signature verification.
             */
            $api = new Api(
                (string) config(
                    'services.razorpay.key_id'
                ),
                (string) config(
                    'services.razorpay.key_secret'
                )
            );

            $api->utility->verifyWebhookSignature(
                $rawPayload,
                $signature,
                $webhookSecret
            );
        } catch (
            SignatureVerificationError $exception
        ) {
            Log::warning(
                'Invalid Razorpay webhook signature.',
                [
                    'event_id' => $eventId,
                    'message' =>
                        $exception->getMessage(),
                ]
            );

            return response()->json([
                'success' => false,
                'message' =>
                    'Invalid webhook signature.',
            ], 401);
        }

        $payload = json_decode(
            $rawPayload,
            true
        );

        if (
            ! is_array($payload)
            || empty($payload['event'])
        ) {
            return response()->json([
                'success' => false,
                'message' =>
                    'Invalid webhook payload.',
            ], 422);
        }

        /*
         * Header absent ho to deterministic fallback.
         */
        if (blank($eventId)) {
            $eventId = hash(
                'sha256',
                $rawPayload
            );
        }

        $eventName = $payload['event'];

        try {
            $webhookEvent =
                RazorpayWebhookEvent::firstOrCreate(
                    [
                        'event_id' => $eventId,
                    ],
                    [
                        'event_name' => $eventName,
                        'payload' => $payload,
                    ]
                );

            /*
             * Already processed duplicate event.
             */
            if ($webhookEvent->processed_at) {
                return response()->json([
                    'success' => true,
                    'message' =>
                        'Webhook already processed.',
                ]);
            }

            DB::transaction(
                function () use (
                    $webhookEvent,
                    $eventName,
                    $payload,
                    $auditService
                ) {
                    $webhookEvent =
                        RazorpayWebhookEvent::query()
                            ->whereKey(
                                $webhookEvent->id
                            )
                            ->lockForUpdate()
                            ->firstOrFail();

                    if ($webhookEvent->processed_at) {
                        return;
                    }

                    match ($eventName) {
                        'payment.captured' =>
                            $this->handlePaymentCaptured(
                                $payload,
                                $auditService
                            ),

                        'payment.failed' =>
                            $this->handlePaymentFailed(
                                $payload,
                                $auditService
                            ),

                        default => null,
                    };

                    $webhookEvent->update([
                        'processed_at' => now(),
                    ]);
                },
                attempts: 3
            );

            return response()->json([
                'success' => true,
                'message' =>
                    'Webhook processed successfully.',
            ]);
        } catch (Throwable $exception) {
            Log::error(
                'Razorpay webhook processing failed.',
                [
                    'event_id' => $eventId,
                    'event' => $eventName,
                    'message' =>
                        $exception->getMessage(),
                    'exception' => $exception,
                ]
            );

            /*
             * 500 response par Razorpay retry karega.
             */
            return response()->json([
                'success' => false,
                'message' =>
                    'Webhook processing failed.',
            ], 500);
        }
    }

    private function handlePaymentCaptured(
        array $payload,
        AuditService $auditService
    ): void {
        $entity =
            $payload['payload']['payment']['entity']
            ?? null;

        if (! is_array($entity)) {
            return;
        }

        $razorpayOrderId =
            $entity['order_id'] ?? null;

        $razorpayPaymentId =
            $entity['id'] ?? null;

        if (
            ! $razorpayOrderId
            || ! $razorpayPaymentId
        ) {
            return;
        }

        $payment = Payment::query()
            ->where(
                'razorpay_order_id',
                $razorpayOrderId
            )
            ->lockForUpdate()
            ->first();

        if (! $payment) {
            Log::warning(
                'Webhook payment record not found.',
                [
                    'razorpay_order_id' =>
                        $razorpayOrderId,
                ]
            );

            return;
        }

        /*
         * Already paid event safely ignore.
         */
        if (
            $payment->status
            === Payment::STATUS_PAID
        ) {
            return;
        }

        $order = Order::query()
            ->whereKey($payment->order_id)
            ->lockForUpdate()
            ->firstOrFail();

        $expectedAmount = (int) round(
            (float) $order->total * 100
        );

        if (
            (int) ($entity['amount'] ?? 0)
            !== $expectedAmount
        ) {
            throw new \RuntimeException(
                'Webhook payment amount mismatch.'
            );
        }

        if (
            ($entity['currency'] ?? null)
            !== 'INR'
        ) {
            throw new \RuntimeException(
                'Webhook payment currency mismatch.'
            );
        }

        $oldValues = [
            'payment_status' =>
                $order->payment_status,

            'order_status' =>
                $order->status,
        ];

        $payment->update([
            'razorpay_payment_id' =>
                $razorpayPaymentId,

            'status' =>
                Payment::STATUS_PAID,

            'payment_method' =>
                $entity['method'] ?? 'razorpay',

            'raw_response' => $entity,
            'failure_reason' => null,
        ]);

        $orderData = [
            'payment_status' =>
                Order::PAYMENT_PAID,
        ];

        /*
         * Cancelled order ko confirmed nahi karenge.
         */
        if (
            $order->status
            !== Order::STATUS_CANCELLED
        ) {
            $orderData['status'] =
                Order::STATUS_CONFIRMED;
        }

        $order->update($orderData);

        $auditService->log(
            AuditLog::PAYMENT_SUCCESS,
            $payment,
            $order->user_id,
            $oldValues,
            [
                'payment_status' =>
                    $order->payment_status,

                'order_status' =>
                    $order->status,

                'razorpay_payment_id' =>
                    $razorpayPaymentId,

                'amount' =>
                    $payment->amount,
            ]
        );
    }

    private function handlePaymentFailed(
        array $payload,
        AuditService $auditService
    ): void {
        $entity =
            $payload['payload']['payment']['entity']
            ?? null;

        if (! is_array($entity)) {
            return;
        }

        $razorpayOrderId =
            $entity['order_id'] ?? null;

        if (! $razorpayOrderId) {
            return;
        }

        $payment = Payment::query()
            ->where(
                'razorpay_order_id',
                $razorpayOrderId
            )
            ->lockForUpdate()
            ->first();

        if (! $payment) {
            return;
        }

        /*
         * Paid payment ko failed mein downgrade nahi karenge.
         */
        if (
            $payment->status
            === Payment::STATUS_PAID
        ) {
            return;
        }

        $order = Order::query()
            ->whereKey($payment->order_id)
            ->lockForUpdate()
            ->firstOrFail();

        $failureReason =
            $entity['error_description']
            ?? $entity['error_reason']
            ?? 'Payment failed.';

        $payment->update([
            'razorpay_payment_id' =>
                $entity['id'] ?? null,

            'status' =>
                Payment::STATUS_FAILED,

            'payment_method' =>
                $entity['method'] ?? null,

            'raw_response' => $entity,

            'failure_reason' =>
                $failureReason,
        ]);

        /*
         * Order pending rahega so user retry/cancel kar sake.
         */
        $order->update([
            'payment_status' =>
                Order::PAYMENT_FAILED,
        ]);

        $auditService->log(
            AuditLog::PAYMENT_FAILED,
            $payment,
            $order->user_id,
            null,
            [
                'payment_status' =>
                    $order->payment_status,

                'razorpay_payment_id' =>
                    $payment->razorpay_payment_id,

                'failure_reason' =>
                    $failureReason,
            ]
        );
    }
}