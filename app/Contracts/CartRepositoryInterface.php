<?php

namespace App\Contracts;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;

interface CartRepositoryInterface
{
    public function getOrCreateActiveCart(User $user): Cart;

    public function getActiveCartWithItems(User $user): Cart;

    public function findItemInCart(
        Cart $cart,
        int $cartItemId
    ): CartItem;

    public function findProductForUpdate(int $productId): Product;

    public function createItem(
        Cart $cart,
        Product $product,
        int $quantity
    ): CartItem;

    public function updateItemQuantity(
        CartItem $cartItem,
        int $quantity
    ): CartItem;

    public function deleteItem(CartItem $cartItem): void;

    public function clearCart(Cart $cart): void;
}