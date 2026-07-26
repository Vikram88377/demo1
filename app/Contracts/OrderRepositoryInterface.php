<?php

namespace App\Contracts;

use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface OrderRepositoryInterface
{
    public function create(array $data): Order;

    public function createItems(
        Order $order,
        array $items
    ): void;

    public function findByIdempotencyKey(
        int $userId,
        string $idempotencyKey
    ): ?Order;

    public function findOwnedOrFail(
        int $orderId,
        int $userId
    ): Order;

    public function findOwnedByNumberOrFail(
        string $orderNumber,
        int $userId
    ): Order;

    public function findOwnedForUpdate(
        int $orderId,
        int $userId
    ): Order;

    public function paginateForUser(
        int $userId,
        int $perPage = 10
    ): LengthAwarePaginator;

    public function update(
        Order $order,
        array $data
    ): Order;
}