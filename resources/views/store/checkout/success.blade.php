@extends('store.layouts.app')

@section('title', 'Order Created - MiniCommerce')

@section('content')
    @php
        $shippingAddress = $order->shipping_address ?? [];

        $statusClass = match ($order->status) {
            'confirmed' => 'text-bg-primary',
            'processing' => 'text-bg-info',
            'completed' => 'text-bg-success',
            'cancelled', 'failed' => 'text-bg-danger',
            default => 'text-bg-warning',
        };

        $paymentClass = match ($order->payment_status) {
            'paid' => 'text-bg-success',
            'failed' => 'text-bg-danger',
            'refunded' => 'text-bg-info',
            default => 'text-bg-warning',
        };
    @endphp

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4 p-md-5">
                        <div class="text-center mb-5">
                            <div class="success-icon mb-3">
                                ✓
                            </div>

                            <h1 class="fw-bold">
                                Order Created Successfully
                            </h1>

                            <p class="text-muted mb-3">
                                Your order has been created.
                                Razorpay payment is currently pending.
                            </p>

                            <div class="d-flex justify-content-center gap-2">
                                <span
                                    class="badge {{ $statusClass }}
                                    text-capitalize"
                                >
                                    Order: {{ $order->status }}
                                </span>

                                <span
                                    class="badge {{ $paymentClass }}
                                    text-capitalize"
                                >
                                    Payment: {{ $order->payment_status }}
                                </span>
                            </div>
                        </div>

                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="bg-light rounded p-4 h-100">
                                    <h5 class="fw-bold mb-3">
                                        Order Information
                                    </h5>

                                    <div
                                        class="d-flex justify-content-between
                                        mb-3"
                                    >
                                        <span>Order Number</span>

                                        <strong>
                                            {{ $order->order_number }}
                                        </strong>
                                    </div>

                                    <div
                                        class="d-flex justify-content-between
                                        mb-3"
                                    >
                                        <span>Order Date</span>

                                        <strong>
                                            {{ optional(
                                                $order->placed_at
                                                ?? $order->created_at
                                            )->format('d M Y') }}
                                        </strong>
                                    </div>

                                    <div
                                        class="d-flex justify-content-between"
                                    >
                                        <span>Payment Method</span>

                                        <strong class="text-capitalize">
                                            {{ $order->payment_method
                                                ?? 'razorpay' }}
                                        </strong>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="bg-light rounded p-4 h-100">
                                    <h5 class="fw-bold mb-3">
                                        Delivery Address
                                    </h5>

                                    @if(! empty($shippingAddress))
                                        <strong class="d-block mb-2">
                                            {{ $shippingAddress['full_name']
                                                ?? 'Customer' }}
                                        </strong>

                                        <p class="text-muted small mb-2">
                                            {{ collect([
                                                $shippingAddress['address_line_1']
                                                    ?? null,

                                                $shippingAddress['address_line_2']
                                                    ?? null,

                                                $shippingAddress['landmark']
                                                    ?? null,

                                                $shippingAddress['city']
                                                    ?? null,

                                                $shippingAddress['state']
                                                    ?? null,

                                                $shippingAddress['postal_code']
                                                    ?? null,

                                                $shippingAddress['country']
                                                    ?? null,
                                            ])->filter()->implode(', ') }}
                                        </p>

                                        <div>
                                            <strong>Phone:</strong>

                                            {{ $shippingAddress['phone']
                                                ?? 'Not available' }}
                                        </div>
                                    @elseif($order->address)
                                        <strong class="d-block mb-2">
                                            {{ $order->address->full_name }}
                                        </strong>

                                        <p class="text-muted small mb-2">
                                            {{ $order->address->full_address }}
                                        </p>

                                        <div>
                                            <strong>Phone:</strong>
                                            {{ $order->address->phone }}
                                        </div>
                                    @else
                                        <p class="text-muted mb-0">
                                            Address information unavailable.
                                        </p>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="mt-5">
                            <h4 class="fw-bold mb-3">
                                Ordered Items
                            </h4>

                            @foreach($order->items as $item)
                                <div
                                    class="d-flex justify-content-between
                                    align-items-center gap-3 py-3
                                    {{ ! $loop->last ? 'border-bottom' : '' }}"
                                >
                                    <div>
                                        <h6 class="fw-bold mb-1">
                                            {{ $item->product_name }}
                                        </h6>

                                        <span class="text-muted small">
                                            ₹{{ number_format(
                                                $item->price,
                                                2
                                            ) }}
                                            × {{ $item->quantity }}
                                        </span>
                                    </div>

                                    <strong>
                                        ₹{{ number_format(
                                            $item->total,
                                            2
                                        ) }}
                                    </strong>
                                </div>
                            @endforeach
                        </div>

                        <div class="bg-light rounded p-4 mt-4">
                            <div
                                class="d-flex justify-content-between mb-2"
                            >
                                <span>Subtotal</span>

                                <strong>
                                    ₹{{ number_format(
                                        $order->subtotal,
                                        2
                                    ) }}
                                </strong>
                            </div>

                            <div
                                class="d-flex justify-content-between mb-2"
                            >
                                <span>Tax</span>

                                <strong>
                                    ₹{{ number_format(
                                        $order->tax,
                                        2
                                    ) }}
                                </strong>
                            </div>

                            <div
                                class="d-flex justify-content-between mb-2"
                            >
                                <span>Shipping</span>

                                <strong>
                                    @if($order->shipping_charge > 0)
                                        ₹{{ number_format(
                                            $order->shipping_charge,
                                            2
                                        ) }}
                                    @else
                                        <span class="text-success">
                                            FREE
                                        </span>
                                    @endif
                                </strong>
                            </div>

                            <hr>

                            <div
                                class="d-flex justify-content-between"
                            >
                                <span class="fs-5 fw-bold">
                                    Grand Total
                                </span>

                                <strong class="fs-5 text-primary">
                                    ₹{{ number_format(
                                        $order->total,
                                        2
                                    ) }}
                                </strong>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2 mt-5">
                            <a
                                href="{{ route('home') }}"
                                class="btn btn-outline-primary flex-grow-1"
                            >
                                Continue Shopping
                            </a>

                            <a
                                href="{{ route('orders.show', $order) }}"
                                class="btn btn-primary flex-grow-1"
                            >
                                View Order Details
                            </a>
                        </div>

                        <p class="text-muted small text-center mt-3 mb-0">
                            Razorpay payment will be connected in the
                            next payment step.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .success-icon {
            width: 80px;
            height: 80px;
            margin-inline: auto;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #d1e7dd;
            color: #198754;
            font-size: 42px;
            font-weight: 700;
        }
    </style>
@endpush