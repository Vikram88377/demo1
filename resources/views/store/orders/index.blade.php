@extends('store.layouts.app')

@section('title', 'My Orders - MiniCommerce')

@section('content')
    <div class="container py-5">
        <div
            class="d-flex flex-wrap justify-content-between
            align-items-center gap-3 mb-4"
        >
            <div>
                <h1 class="fw-bold mb-1">
                    My Orders
                </h1>

                <p class="text-muted mb-0">
                    View and manage your recent orders.
                </p>
            </div>

            <a
                href="{{ route('home') }}"
                class="btn btn-outline-primary"
            >
                Continue Shopping
            </a>
        </div>

        @if($orders->isEmpty())
            <div class="card border-0 shadow-sm">
                <div class="card-body p-5 text-center">
                    <div class="empty-order-icon mb-3">
                        🛍️
                    </div>

                    <h3 class="fw-bold">
                        No orders found
                    </h3>

                    <p class="text-muted">
                        You have not placed any orders yet.
                    </p>

                    <a
                        href="{{ route('home') }}"
                        class="btn btn-primary"
                    >
                        Start Shopping
                    </a>
                </div>
            </div>
        @else
            <div class="row g-4">
                @foreach($orders as $order)
                    @php
                        $statusClass = match ($order->status) {
                            'confirmed' => 'text-bg-primary',
                            'processing' => 'text-bg-info',
                            'completed' => 'text-bg-success',
                            'cancelled' => 'text-bg-danger',
                            'failed' => 'text-bg-danger',
                            default => 'text-bg-warning',
                        };

                        $paymentClass = match (
                            $order->payment_status
                        ) {
                            'paid' => 'text-bg-success',
                            'failed' => 'text-bg-danger',
                            'refunded' => 'text-bg-info',
                            default => 'text-bg-warning',
                        };
                    @endphp

                    <div class="col-12">
                        <div
                            class="card border-0 shadow-sm
                            order-card"
                        >
                            <div class="card-body p-4">
                                <div
                                    class="d-flex flex-wrap
                                    justify-content-between gap-3"
                                >
                                    <div>
                                        <div class="text-muted small mb-1">
                                            Order Number
                                        </div>

                                        <h5 class="fw-bold mb-1">
                                            {{ $order->order_number }}
                                        </h5>

                                        <div class="text-muted small">
                                            Placed on
                                            {{ optional(
                                                $order->placed_at
                                                ?? $order->created_at
                                            )->format('d M Y, h:i A') }}
                                        </div>
                                    </div>

                                    <div class="text-md-end">
                                        <div class="mb-2">
                                            <span
                                                class="badge {{ $statusClass }}
                                                text-capitalize"
                                            >
                                                {{ $order->status }}
                                            </span>

                                            <span
                                                class="badge {{ $paymentClass }}
                                                text-capitalize"
                                            >
                                                Payment:
                                                {{ $order->payment_status }}
                                            </span>
                                        </div>

                                        <div class="fs-5 fw-bold text-primary">
                                            ₹{{ number_format(
                                                $order->total,
                                                2
                                            ) }}
                                        </div>
                                    </div>
                                </div>

                                <hr>

                                <div
                                    class="d-flex flex-wrap
                                    justify-content-between
                                    align-items-center gap-3"
                                >
                                    <div class="text-muted">
                                        <strong>
                                            {{ $order->items->sum('quantity') }}
                                        </strong>

                                        item(s)

                                        <span class="mx-2">•</span>

                                        {{ $order->items->count() }}
                                        product(s)
                                    </div>

                                    <a
                                        href="{{ route(
                                            'orders.show',
                                            $order
                                        ) }}"
                                        class="btn btn-outline-primary"
                                    >
                                        View Order Details
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if($orders->hasPages())
                <div class="mt-4">
                    {{ $orders->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection

@push('styles')
    <style>
        .order-card {
            border-radius: 14px;
            transition:
                transform 0.2s ease,
                box-shadow 0.2s ease;
        }

        .order-card:hover {
            transform: translateY(-3px);
            box-shadow:
                0 12px 30px rgba(0, 0, 0, 0.08) !important;
        }

        .empty-order-icon {
            font-size: 64px;
        }
    </style>
@endpush