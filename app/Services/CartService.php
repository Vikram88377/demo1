<?php

namespace App\Services;

use App\Contracts\CartRepositoryInterface;
use App\Models\Cart;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class CartService
{
    public function __construct(
        private readonly CartRepositoryInterface $cartRepository
    ) {
    }

    public function getCart(User $user): Cart
    {
        return $this->cartRepository
            ->getActiveCartWithItems($user);
    }

    public function addItem(
        User $user,
        int $productId,
        int $quantity
    ): Cart {
        return DB::transaction(function () use (
            $user,
            $productId,
            $quantity
        ) {
            $cart = $this->cartRepository
                ->getOrCreateActiveCart($user);

            $product = $this->cartRepository
                ->findProductForUpdate($productId);

            $existingItem = $cart->items()
                ->where('product_id', $product->id)
                ->first();

            $newQuantity = $existingItem
                ? $existingItem->quantity + $quantity
                : $quantity;

            if ($newQuantity > 10) {
                throw new DomainException(
                    'Maximum 10 units of one product are allowed.'
                );
            }

            if ($product->stock < $newQuantity) {
                throw new DomainException(
                    'Requested quantity is not available in stock.'
                );
            }

            if ($existingItem) {
                $this->cartRepository->updateItemQuantity(
                    $existingItem,
                    $newQuantity
                );
            } else {
                $this->cartRepository->createItem(
                    $cart,
                    $product,
                    $quantity
                );
            }

            return $this->cartRepository
                ->getActiveCartWithItems($user);
        });
    }

    public function updateItem(
        User $user,
        int $cartItemId,
        int $quantity
    ): Cart {
        return DB::transaction(function () use (
            $user,
            $cartItemId,
            $quantity
        ) {
            $cart = $this->cartRepository
                ->getOrCreateActiveCart($user);

            $cartItem = $this->cartRepository
                ->findItemInCart($cart, $cartItemId);

            $product = $this->cartRepository
                ->findProductForUpdate($cartItem->product_id);

            if ($product->stock < $quantity) {
                throw new DomainException(
                    'Requested quantity is not available in stock.'
                );
            }

            $this->cartRepository->updateItemQuantity(
                $cartItem,
                $quantity
            );

            return $this->cartRepository
                ->getActiveCartWithItems($user);
        });
    }

    public function removeItem(
        User $user,
        int $cartItemId
    ): Cart {
        return DB::transaction(function () use (
            $user,
            $cartItemId
        ) {
            $cart = $this->cartRepository
                ->getOrCreateActiveCart($user);

            $cartItem = $this->cartRepository
                ->findItemInCart($cart, $cartItemId);

            $this->cartRepository->deleteItem($cartItem);

            return $this->cartRepository
                ->getActiveCartWithItems($user);
        });
    }

    public function clearCart(User $user): Cart
    {
        return DB::transaction(function () use ($user) {
            $cart = $this->cartRepository
                ->getOrCreateActiveCart($user);

            $this->cartRepository->clearCart($cart);

            return $this->cartRepository
                ->getActiveCartWithItems($user);
        });
    }
}