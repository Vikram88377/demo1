<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\PaymentException;
use App\Http\Controllers\Controller;
use App\Http\Requests\VerifyPaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\Payment;
use App\Services\RazorpayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class PaymentController extends Controller
{
    public function create(
        Request $request,
        Order $order,
        RazorpayService $razorpayService
    ): JsonResponse {
        if (
            (int) $order->user_id
            !== (int) $request->user()->id
        ) {
            abort(404);
        }

        try {
            $order->load([
                'user',
                'address',
                'items',
            ]);

            $checkoutData =
                $razorpayService->createPaymentOrder(
                    $order
                );

            return response()->json([
                'success' => true,

                'message' =>
                    'Razorpay order created successfully.',

                'data' => [
                    'order' =>
                        new OrderResource($order),

                    'razorpay' =>
                        $checkoutData,
                ],
            ]);
        } catch (PaymentException $exception) {
            return response()->json([
                'success' => false,
                'message' =>
                    $exception->getMessage(),
                'data' => null,
            ], 422);
        } catch (Throwable $exception) {
            Log::error(
                'API Razorpay order creation failed.',
                [
                    'order_id' => $order->id,
                    'user_id' =>
                        $request->user()?->id,
                    'message' =>
                        $exception->getMessage(),
                    'exception' => $exception,
                ]
            );

            return response()->json([
                'success' => false,
                'message' =>
                    'Unable to start Razorpay payment.',
                'data' => null,
            ], 500);
        }
    }

    public function verify(
        VerifyPaymentRequest $request,
        Order $order,
        RazorpayService $razorpayService
    ): JsonResponse {
        try {
            $payment =
                $razorpayService->verifyPayment(
                    $order,
                    $request->validated()
                );

            $order->refresh()->load('items');

            $isPaid =
                $payment->status
                === Payment::STATUS_PAID;

            return response()->json([
                'success' => $isPaid,

                'message' => $isPaid
                    ? 'Payment verified successfully.'
                    : 'Payment verified but capture is pending.',

                'data' => [
                    'payment' =>
                        new PaymentResource($payment),

                    'order' =>
                        new OrderResource($order),
                ],
            ], $isPaid ? 200 : 202);
        } catch (PaymentException $exception) {
            return response()->json([
                'success' => false,
                'message' =>
                    $exception->getMessage(),
                'data' => null,
            ], 422);
        } catch (Throwable $exception) {
            Log::error(
                'API payment verification failed.',
                [
                    'order_id' => $order->id,
                    'user_id' =>
                        $request->user()?->id,
                    'message' =>
                        $exception->getMessage(),
                    'exception' => $exception,
                ]
            );

            return response()->json([
                'success' => false,
                'message' =>
                    'Unable to verify payment.',
                'data' => null,
            ], 500);
        }
    }
}