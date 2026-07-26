<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cart\AddToCartRequest;
use App\Http\Requests\Cart\UpdateCartItemRequest;
use App\Http\Resources\CartResource;
use App\Services\CartService;
use App\Traits\ApiResponseTrait;
use DomainException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class CartController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly CartService $cartService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $cart = $this->cartService->getCart(
            $request->user()
        );

        return $this->successResponse(
            data: new CartResource($cart),
            message: 'Cart fetched successfully.'
        );
    }

    public function store(
        AddToCartRequest $request
    ): JsonResponse {
        try {
            $cart = $this->cartService->addItem(
                $request->user(),
                $request->integer('product_id'),
                $request->integer('quantity')
            );

            return $this->successResponse(
                data: new CartResource($cart),
                message: 'Product added to cart successfully.',
                statusCode: 201
            );
        } catch (DomainException $exception) {
            return $this->errorResponse(
                message: $exception->getMessage(),
                statusCode: 422
            );
        } catch (ModelNotFoundException) {
            return $this->errorResponse(
                message: 'Product not found.',
                statusCode: 404
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->errorResponse(
                message: 'Unable to add product to cart.',
                statusCode: 500
            );
        }
    }

    public function update(
        UpdateCartItemRequest $request,
        int $cartItem
    ): JsonResponse {
        try {
            $cart = $this->cartService->updateItem(
                $request->user(),
                $cartItem,
                $request->integer('quantity')
            );

            return $this->successResponse(
                data: new CartResource($cart),
                message: 'Cart item updated successfully.'
            );
        } catch (DomainException $exception) {
            return $this->errorResponse(
                message: $exception->getMessage(),
                statusCode: 422
            );
        } catch (ModelNotFoundException) {
            return $this->errorResponse(
                message: 'Cart item not found.',
                statusCode: 404
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->errorResponse(
                message: 'Unable to update cart item.',
                statusCode: 500
            );
        }
    }

    public function destroy(
        Request $request,
        int $cartItem
    ): JsonResponse {
        try {
            $cart = $this->cartService->removeItem(
                $request->user(),
                $cartItem
            );

            return $this->successResponse(
                data: new CartResource($cart),
                message: 'Cart item removed successfully.'
            );
        } catch (ModelNotFoundException) {
            return $this->errorResponse(
                message: 'Cart item not found.',
                statusCode: 404
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->errorResponse(
                message: 'Unable to remove cart item.',
                statusCode: 500
            );
        }
    }

    public function clear(Request $request): JsonResponse
    {
        try {
            $cart = $this->cartService->clearCart(
                $request->user()
            );

            return $this->successResponse(
                data: new CartResource($cart),
                message: 'Cart cleared successfully.'
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->errorResponse(
                message: 'Unable to clear cart.',
                statusCode: 500
            );
        }
    }
}