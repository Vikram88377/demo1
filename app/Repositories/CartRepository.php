<?php

namespace App\Repositories;

use App\Contracts\CartRepositoryInterface;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;

class CartRepository implements CartRepositoryInterface
{
    public function getOrCreateActiveCart(User $user): Cart
    {
        return Cart::query()->firstOrCreate(
            [
                'user_id' => $user->id,
                'status' => 'active',
            ]
        );
    }

    public function getActiveCartWithItems(User $user): Cart
    {
        $cart = $this->getOrCreateActiveCart($user);

        return $cart->load([
            'items.product',
        ]);
    }

    public function findItemInCart(
        Cart $cart,
        int $cartItemId
    ): CartItem {
        return $cart->items()
            ->whereKey($cartItemId)
            ->firstOrFail();
    }

    public function findProductForUpdate(int $productId): Product
    {
        return Product::query()
            ->where('status', true)
            ->lockForUpdate()
            ->findOrFail($productId);
    }

    public function createItem(
        Cart $cart,
        Product $product,
        int $quantity
    ): CartItem {
        return $cart->items()->create([
            'product_id' => $product->id,
            'quantity' => $quantity,
            'price' => $product->price,
        ]);
    }

    public function updateItemQuantity(
        CartItem $cartItem,
        int $quantity
    ): CartItem {
        $cartItem->update([
            'quantity' => $quantity,
        ]);

        return $cartItem->refresh();
    }

    public function deleteItem(CartItem $cartItem): void
    {
        $cartItem->delete();
    }

    public function clearCart(Cart $cart): void
    {
        $cart->items()->delete();
    }
}