<?php

namespace App\Repositories;

use App\Contracts\OrderRepositoryInterface;
use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class OrderRepository implements OrderRepositoryInterface
{
    public function create(array $data): Order
    {
        return Order::create($data);
    }

    public function createItems(
        Order $order,
        array $items
    ): void {
        $order->items()->createMany($items);
    }

    public function findByIdempotencyKey(
        int $userId,
        string $idempotencyKey
    ): ?Order {
        return Order::query()
            ->with(['items.product', 'address'])
            ->where('user_id', $userId)
            ->where('idempotency_key', $idempotencyKey)
            ->first();
    }

    public function findOwnedOrFail(
        int $orderId,
        int $userId
    ): Order {
        return Order::query()
            ->with(['items.product', 'address'])
            ->where('id', $orderId)
            ->where('user_id', $userId)
            ->firstOrFail();
    }

    public function findOwnedByNumberOrFail(
        string $orderNumber,
        int $userId
    ): Order {
        return Order::query()
            ->with(['items.product', 'address'])
            ->where('order_number', $orderNumber)
            ->where('user_id', $userId)
            ->firstOrFail();
    }

    public function findOwnedForUpdate(
        int $orderId,
        int $userId
    ): Order {
        return Order::query()
            ->where('id', $orderId)
            ->where('user_id', $userId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    public function paginateForUser(
        int $userId,
        int $perPage = 10
    ): LengthAwarePaginator {
        return Order::query()
            ->with([
                'items:id,order_id,product_id,product_name,price,quantity,total',
            ])
            ->where('user_id', $userId)
            ->latest()
            ->paginate($perPage);
    }

    public function update(
        Order $order,
        array $data
    ): Order {
        $order->update($data);

        return $order->refresh();
    }
}