<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\PaymentException;
use App\Http\Controllers\Controller;
use App\Http\Requests\VerifyPaymentRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Services\RazorpayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class PaymentController extends Controller
{
    public function show(
        Request $request,
        Order $order,
        RazorpayService $razorpayService
    ): View|RedirectResponse {
        abort_unless(
            (int) $order->user_id
                === (int) $request->user()->id,
            403
        );

        if (
            $order->payment_status
            === Order::PAYMENT_PAID
        ) {
            return redirect()
                ->route('orders.success', $order)
                ->with(
                    'success',
                    'This order is already paid.'
                );
        }

        if (
            $order->status
            === Order::STATUS_CANCELLED
        ) {
            return redirect()
                ->route('orders.show', $order)
                ->with(
                    'error',
                    'Cancelled order cannot be paid.'
                );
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

            return view(
                'store.payments.checkout',
                compact(
                    'order',
                    'checkoutData'
                )
            );
        } catch (PaymentException $exception) {
            return redirect()
                ->route('orders.show', $order)
                ->with(
                    'error',
                    $exception->getMessage()
                );
        } catch (Throwable $exception) {
            Log::error(
                'Razorpay checkout creation failed.',
                [
                    'order_id' => $order->id,
                    'message' =>
                        $exception->getMessage(),
                    'exception' => $exception,
                ]
            );

            return redirect()
                ->route('orders.show', $order)
                ->with(
                    'error',
                    'Unable to start Razorpay payment.'
                );
        }
    }

    public function verify(
        VerifyPaymentRequest $request,
        Order $order,
        RazorpayService $razorpayService
    ): RedirectResponse {
        try {
            $payment =
                $razorpayService->verifyPayment(
                    $order,
                    $request->validated()
                );

            if (
                $payment->status
                === Payment::STATUS_PAID
            ) {
                return redirect()
                    ->route('orders.success', $order)
                    ->with(
                        'success',
                        'Payment completed successfully.'
                    );
            }

            return redirect()
                ->route('orders.show', $order)
                ->with(
                    'warning',
                    'Payment received but capture is pending.'
                );
        } catch (PaymentException $exception) {
            return redirect()
                ->route('orders.show', $order)
                ->with(
                    'error',
                    $exception->getMessage()
                );
        } catch (Throwable $exception) {
            Log::error(
                'Razorpay payment verification failed.',
                [
                    'order_id' => $order->id,
                    'message' =>
                        $exception->getMessage(),
                    'exception' => $exception,
                ]
            );

            return redirect()
                ->route('orders.show', $order)
                ->with(
                    'error',
                    'Unable to verify payment.'
                );
        }
    }
}