<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\OrderCancellationException;
use App\Http\Controllers\Controller;
use App\Http\Requests\CancelOrderRequest;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(
        Request $request,
        OrderService $orderService
    ): View {
        $orders = $orderService->getUserOrders(
            $request->user()->id,
            10
        );

        return view(
            'store.orders.index',
            compact('orders')
        );
    }

    public function show(
        Request $request,
        Order $order,
        OrderService $orderService
    ): View {
        $order = $orderService->getUserOrder(
            $order->id,
            $request->user()->id
        );

        return view(
            'store.orders.show',
            compact('order')
        );
    }

    public function cancel(
        CancelOrderRequest $request,
        Order $order,
        OrderService $orderService
    ): RedirectResponse {
        try {
            $orderService->cancelOrder(
                $order->id,
                $request->user()->id,
                $request->validated('reason')
            );

            return redirect()
                ->route('orders.show', $order)
                ->with(
                    'success',
                    'Order cancelled and stock restored successfully.'
                );
        } catch (
            OrderCancellationException $exception
        ) {
            return redirect()
                ->route('orders.show', $order)
                ->with(
                    'error',
                    $exception->getMessage()
                );
        }
    }
}