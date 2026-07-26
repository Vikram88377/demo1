<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\EmptyCartException;
use App\Exceptions\InsufficientStockException;
use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Http\Resources\OrderResource;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

class CheckoutController extends Controller
{
    public function store(
        CheckoutRequest $request,
        OrderService $orderService
    ): JsonResponse {
        try {
            $order = $orderService->placeOrder(
                $request->user()->id,
                $request->validated()
            );

            return response()->json([
                'success' => true,
                'message' =>
                    'Order created successfully.',

                'data' => [
                    'order' =>
                        new OrderResource($order),
                ],
            ], 201);
        } catch (
            EmptyCartException
            | InsufficientStockException $exception
        ) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
                'data' => null,
            ], 422);
        } catch (Throwable $exception) {
            Log::error('API order placement failed.', [
                'user_id' => $request->user()?->id,
                'message' => $exception->getMessage(),
                'exception' => $exception,
            ]);

            return response()->json([
                'success' => false,
                'message' =>
                    'Unable to place your order.',
                'data' => null,
            ], 500);
        }
    }
}