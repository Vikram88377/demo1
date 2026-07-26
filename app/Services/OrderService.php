<?php

namespace App\Services;

use App\Contracts\OrderRepositoryInterface;
use App\Exceptions\EmptyCartException;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\OrderCancellationException;
use App\Models\Address;
use App\Models\AuditLog;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class OrderService
{
    public function __construct(
        private readonly OrderRepositoryInterface $orderRepository,
        private readonly AuditService $auditService
    ) {
    }

    /**
     * Place a new order.
     *
     * @throws Throwable
     */
    public function placeOrder(
        int $userId,
        array $data
    ): Order {
        /*
         * First idempotency check:
         * Same request repeat hone par existing order return hoga.
         */
        $existingOrder =
            $this->orderRepository->findByIdempotencyKey(
                $userId,
                $data['idempotency_key']
            );

        if ($existingOrder) {
            return $existingOrder;
        }

        try {
            return DB::transaction(
                function () use ($userId, $data) {
                    /*
                     * Transaction ke andar second idempotency check.
                     */
                    $existingOrder =
                        $this->orderRepository
                            ->findByIdempotencyKey(
                                $userId,
                                $data['idempotency_key']
                            );

                    if ($existingOrder) {
                        return $existingOrder;
                    }

                    /*
                     * User sirf apna address use kar sakta hai.
                     */
                    $address = Address::query()
                        ->where('id', $data['address_id'])
                        ->where('user_id', $userId)
                        ->firstOrFail();

                    /*
                     * Active cart ko lock karenge.
                     */
                    $cart = Cart::query()
                        ->where('user_id', $userId)
                        ->where('status', 'active')
                        ->lockForUpdate()
                        ->first();

                    if (! $cart) {
                        throw new EmptyCartException();
                    }

                    $cartItems = $cart->items()
                        ->orderBy('product_id')
                        ->get();

                    if ($cartItems->isEmpty()) {
                        throw new EmptyCartException();
                    }

                    $orderItems = [];
                    $subtotal = 0;

                    foreach ($cartItems as $cartItem) {
                        /*
                         * Product lock overselling prevent karega.
                         */
                        $product = Product::query()
                            ->where('id', $cartItem->product_id)
                            ->where('status', true)
                            ->lockForUpdate()
                            ->first();

                        if (! $product) {
                            throw new EmptyCartException(
                                'A product in your cart is unavailable.'
                            );
                        }

                        $quantity = (int) $cartItem->quantity;

                        if ((int) $product->stock < $quantity) {
                            throw new InsufficientStockException(
                                $product->name
                            );
                        }

                        /*
                         * Latest price database se calculate hogi.
                         */
                        $unitPrice = (float) $product->price;

                        $lineTotal = round(
                            $unitPrice * $quantity,
                            2
                        );

                        $subtotal += $lineTotal;

                        /*
                         * Order item snapshot.
                         */
                        $orderItems[] = [
                            'product_id' => $product->id,
                            'product_name' => $product->name,
                            'product_sku' =>
                                $product->sku ?? null,
                            'price' => $unitPrice,
                            'quantity' => $quantity,
                            'total' => $lineTotal,
                        ];

                        /*
                         * Stock deduction.
                         */
                        $oldStock = (int) $product->stock;

                        $product->decrement(
                            'stock',
                            $quantity
                        );

                        $newStock = $oldStock - $quantity;

                        /*
                         * Stock deduction audit.
                         */
                        $this->auditService->log(
                            AuditLog::STOCK_DEDUCTED,
                            $product,
                            $userId,
                            [
                                'stock' => $oldStock,
                            ],
                            [
                                'stock' => $newStock,
                                'quantity_deducted' => $quantity,
                            ]
                        );
                    }

                    $subtotal = round($subtotal, 2);

                    /*
                     * Coupon support remove kiya gaya hai.
                     */
                    $discount = 0;

                    $taxableAmount = max(
                        0,
                        $subtotal - $discount
                    );

                    $tax = round(
                        $taxableAmount * 0.18,
                        2
                    );

                    $shippingCharge =
                        $subtotal >= 500 ? 0 : 50;

                    $total = round(
                        $taxableAmount
                        + $tax
                        + $shippingCharge,
                        2
                    );

                    /*
                     * Local order create.
                     */
                    $order =
                        $this->orderRepository->create([
                            'order_number' =>
                                $this->generateOrderNumber(),

                            'user_id' => $userId,
                            'address_id' => $address->id,

                            /*
                             * Delivery address snapshot.
                             */
                            'shipping_address' => [
                                'address_type' =>
                                    $address->address_type,

                                'full_name' =>
                                    $address->full_name,

                                'phone' =>
                                    $address->phone,

                                'address_line_1' =>
                                    $address->address_line_1,

                                'address_line_2' =>
                                    $address->address_line_2,

                                'landmark' =>
                                    $address->landmark,

                                'city' =>
                                    $address->city,

                                'state' =>
                                    $address->state,

                                'postal_code' =>
                                    $address->postal_code,

                                'country' =>
                                    $address->country,
                            ],

                            'subtotal' => $subtotal,
                            'discount' => $discount,
                            'tax' => $tax,
                            'shipping_charge' =>
                                $shippingCharge,
                            'total' => $total,

                            'status' =>
                                Order::STATUS_PENDING,

                            'payment_status' =>
                                Order::PAYMENT_PENDING,

                            'payment_method' =>
                                $data['payment_method'],

                            'idempotency_key' =>
                                $data['idempotency_key'],

                            'customer_note' =>
                                $data['customer_note'] ?? null,

                            'placed_at' => now(),
                        ]);

                    /*
                     * Order items create.
                     */
                    $this->orderRepository->createItems(
                        $order,
                        $orderItems
                    );

                    /*
                     * Order creation audit.
                     */
                    $this->auditService->log(
                        AuditLog::ORDER_CREATED,
                        $order,
                        $userId,
                        null,
                        [
                            'order_number' =>
                                $order->order_number,

                            'status' =>
                                $order->status,

                            'payment_status' =>
                                $order->payment_status,

                            'subtotal' =>
                                $order->subtotal,

                            'discount' =>
                                $order->discount,

                            'tax' =>
                                $order->tax,

                            'shipping_charge' =>
                                $order->shipping_charge,

                            'total' =>
                                $order->total,
                        ]
                    );

                    /*
                     * Cart successfully order mein convert ho gaya.
                     */
                    $cart->update([
                        'status' => 'converted',
                    ]);

                    return $order->load([
                        'items.product',
                        'address',
                    ]);
                },
                attempts: 3
            );
        } catch (QueryException $exception) {
            /*
             * Concurrent duplicate request unique key par
             * fail ho to existing order return karenge.
             */
            $existingOrder =
                $this->orderRepository
                    ->findByIdempotencyKey(
                        $userId,
                        $data['idempotency_key']
                    );

            if ($existingOrder) {
                return $existingOrder;
            }

            throw $exception;
        }
    }

    /**
     * Get paginated orders for a customer.
     */
    public function getUserOrders(
        int $userId,
        int $perPage = 10
    ): LengthAwarePaginator {
        return $this->orderRepository->paginateForUser(
            $userId,
            $perPage
        );
    }

    /**
     * Get one customer-owned order.
     */
    public function getUserOrder(
        int $orderId,
        int $userId
    ): Order {
        return $this->orderRepository->findOwnedOrFail(
            $orderId,
            $userId
        );
    }

    /**
     * Cancel order and restore stock.
     *
     * @throws Throwable
     */
    public function cancelOrder(
        int $orderId,
        int $userId,
        ?string $reason = null
    ): Order {
        return DB::transaction(
            function () use (
                $orderId,
                $userId,
                $reason
            ) {
                /*
                 * Lock order to prevent double cancellation.
                 */
                $order =
                    $this->orderRepository
                        ->findOwnedForUpdate(
                            $orderId,
                            $userId
                        );

                if (
                    $order->status
                    === Order::STATUS_CANCELLED
                ) {
                    throw new OrderCancellationException(
                        'This order is already cancelled.'
                    );
                }

                $allowedStatuses = [
                    Order::STATUS_PENDING,
                    Order::STATUS_CONFIRMED,
                ];

                if (! in_array(
                    $order->status,
                    $allowedStatuses,
                    true
                )) {
                    throw new OrderCancellationException(
                        'Only pending or confirmed orders can be cancelled.'
                    );
                }

                /*
                 * Paid orders will require Razorpay refund.
                 */
                if (
                    $order->payment_status
                    === Order::PAYMENT_PAID
                ) {
                    throw new OrderCancellationException(
                        'Paid order cancellation requires a refund.'
                    );
                }

                $oldOrderValues = [
                    'status' =>
                        $order->status,

                    'cancelled_at' =>
                        $order->cancelled_at
                            ?->toDateTimeString(),

                    'cancellation_reason' =>
                        $order->cancellation_reason,
                ];

                /*
                 * Stable ordering reduces deadlock chances.
                 */
                $orderItems = $order->items()
                    ->orderBy('product_id')
                    ->get();

                foreach ($orderItems as $orderItem) {
                    if (! $orderItem->product_id) {
                        continue;
                    }

                    $product = Product::query()
                        ->where(
                            'id',
                            $orderItem->product_id
                        )
                        ->lockForUpdate()
                        ->first();

                    if (! $product) {
                        continue;
                    }

                    $restoreQuantity =
                        (int) $orderItem->quantity;

                    $oldStock = (int) $product->stock;

                    $product->increment(
                        'stock',
                        $restoreQuantity
                    );

                    $newStock =
                        $oldStock + $restoreQuantity;

                    /*
                     * Stock restoration audit.
                     */
                    $this->auditService->log(
                        AuditLog::STOCK_RESTORED,
                        $product,
                        $userId,
                        [
                            'stock' => $oldStock,
                        ],
                        [
                            'stock' => $newStock,

                            'quantity_restored' =>
                                $restoreQuantity,

                            'order_id' =>
                                $order->id,
                        ]
                    );
                }

                /*
                 * Cancel order.
                 */
                $order =
                    $this->orderRepository->update(
                        $order,
                        [
                            'status' =>
                                Order::STATUS_CANCELLED,

                            'cancelled_at' =>
                                now(),

                            'cancellation_reason' =>
                                $reason
                                ?: 'Cancelled by customer',
                        ]
                    );

                /*
                 * Order cancellation audit.
                 */
                $this->auditService->log(
                    AuditLog::ORDER_CANCELLED,
                    $order,
                    $userId,
                    $oldOrderValues,
                    [
                        'status' =>
                            $order->status,

                        'cancelled_at' =>
                            $order->cancelled_at
                                ?->toDateTimeString(),

                        'cancellation_reason' =>
                            $order->cancellation_reason,
                    ]
                );

                return $order->load([
                    'items',
                    'address',
                ]);
            },
            attempts: 3
        );
    }

    /**
     * Generate a unique order number.
     */
    private function generateOrderNumber(): string
    {
        do {
            $orderNumber = 'ORD-'
                .now()->format('Ymd')
                .'-'
                .Str::upper(
                    Str::random(8)
                );
        } while (
            Order::query()
                ->where(
                    'order_number',
                    $orderNumber
                )
                ->exists()
        );

        return $orderNumber;
    }
}