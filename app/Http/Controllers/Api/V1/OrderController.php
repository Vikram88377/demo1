<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\OrderCancellationException;
use App\Http\Controllers\Controller;
use App\Http\Requests\CancelOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class OrderController extends Controller
{
    public function index(
        Request $request,
        OrderService $orderService
    ): JsonResponse {
        $perPage = min(
            max((int) $request->input('per_page', 10), 1),
            50
        );

        $orders = $orderService->getUserOrders(
            $request->user()->id,
            $perPage
        );

        return response()->json([
            'success' => true,
            'message' =>
                'Orders retrieved successfully.',

            'data' => [
                'orders' => OrderResource::collection(
                    $orders->getCollection()
                ),

                'pagination' => [
                    'current_page' =>
                        $orders->currentPage(),

                    'last_page' =>
                        $orders->lastPage(),

                    'per_page' =>
                        $orders->perPage(),

                    'total' =>
                        $orders->total(),

                    'from' =>
                        $orders->firstItem(),

                    'to' =>
                        $orders->lastItem(),
                ],
            ],
        ]);
    }

    public function show(
        Request $request,
        Order $order,
        OrderService $orderService
    ): JsonResponse {
        /*
         * Repository user_id filter ke through
         * ownership security enforce karega.
         */
        $order = $orderService->getUserOrder(
            $order->id,
            $request->user()->id
        );

        return response()->json([
            'success' => true,
            'message' =>
                'Order retrieved successfully.',

            'data' => [
                'order' =>
                    new OrderResource($order),
            ],
        ]);
    }

    public function cancel(
        CancelOrderRequest $request,
        Order $order,
        OrderService $orderService
    ): JsonResponse {
        try {
            $validated = $request->validated();

            $order = $orderService->cancelOrder(
                $order->id,
                $request->user()->id,
                $validated['reason'] ?? null
            );

            return response()->json([
                'success' => true,

                'message' =>
                    'Order cancelled and stock restored successfully.',

                'data' => [
                    'order' =>
                        new OrderResource($order),
                ],
            ]);
        } catch (
            OrderCancellationException $exception
        ) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
                'data' => null,
            ], 422);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'success' => false,
                'message' =>
                    'Unable to cancel this order.',
                'data' => null,
            ], 500);
        }
    }
}