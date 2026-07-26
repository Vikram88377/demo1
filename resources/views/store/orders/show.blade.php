@extends('store.layouts.app')

@section('title', 'Order Details - MiniCommerce')

@section('content')
    @php
        $statusClass = match ($order->status) {
            'confirmed' => 'text-bg-primary',
            'processing' => 'text-bg-info',
            'completed' => 'text-bg-success',
            'cancelled' => 'text-bg-danger',
            'failed' => 'text-bg-danger',
            default => 'text-bg-warning',
        };

        $paymentClass = match ($order->payment_status) {
            'paid' => 'text-bg-success',
            'failed' => 'text-bg-danger',
            'refunded' => 'text-bg-info',
            default => 'text-bg-warning',
        };

        $canCancel = in_array(
            $order->status,
            ['pending', 'confirmed'],
            true
        ) && $order->payment_status !== 'paid';

        $shippingAddress = $order->shipping_address ?? [];
    @endphp

    <div class="container py-5">
        <div
            class="d-flex flex-wrap justify-content-between
            align-items-center gap-3 mb-4"
        >
            <div>
                <a
                    href="{{ route('orders.index') }}"
                    class="text-decoration-none"
                >
                    ← Back to My Orders
                </a>

                <h1 class="fw-bold mt-2 mb-1">
                    Order Details
                </h1>

                <p class="text-muted mb-0">
                    {{ $order->order_number }}
                </p>
            </div>

            <div class="d-flex gap-2">
                <span
                    class="badge {{ $statusClass }}
                    text-capitalize fs-6"
                >
                    {{ $order->status }}
                </span>

                <span
                    class="badge {{ $paymentClass }}
                    text-capitalize fs-6"
                >
                    Payment: {{ $order->payment_status }}
                </span>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                {{-- Order items --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-4">
                        <h4 class="fw-bold mb-4">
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

                                    @if(
                                        isset($item->product_sku)
                                        && $item->product_sku
                                    )
                                        <div class="text-muted small">
                                            SKU:
                                            {{ $item->product_sku }}
                                        </div>
                                    @endif

                                    <div class="text-muted small">
                                        ₹{{ number_format(
                                            $item->price,
                                            2
                                        ) }}
                                        ×
                                        {{ $item->quantity }}
                                    </div>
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
                </div>

                {{-- Delivery address --}}
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h4 class="fw-bold mb-4">
                            Delivery Address
                        </h4>

                        @if(! empty($shippingAddress))
                            <h6 class="fw-bold">
                                {{ $shippingAddress['full_name']
                                    ?? 'Customer' }}
                            </h6>

                            <p class="text-muted mb-2">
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

                            <p class="mb-0">
                                <strong>Phone:</strong>

                                {{ $shippingAddress['phone']
                                    ?? 'Not available' }}
                            </p>
                        @elseif($order->address)
                            <h6 class="fw-bold">
                                {{ $order->address->full_name }}
                            </h6>

                            <p class="text-muted mb-2">
                                {{ $order->address->full_address }}
                            </p>

                            <p class="mb-0">
                                <strong>Phone:</strong>
                                {{ $order->address->phone }}
                            </p>
                        @else
                            <p class="text-muted mb-0">
                                Address information is unavailable.
                            </p>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                {{-- Summary --}}
                <div
                    class="card border-0 shadow-sm
                    position-sticky order-summary"
                >
                    <div class="card-body p-4">
                        <h4 class="fw-bold mb-4">
                            Order Summary
                        </h4>

                        <div
                            class="d-flex justify-content-between mb-3"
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
                            class="d-flex justify-content-between mb-3"
                        >
                            <span>Discount</span>

                            <strong class="text-success">
                                − ₹{{ number_format(
                                    $order->discount,
                                    2
                                ) }}
                            </strong>
                        </div>

                        <div
                            class="d-flex justify-content-between mb-3"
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
                            class="d-flex justify-content-between mb-3"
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
                            class="d-flex justify-content-between mb-4"
                        >
                            <span class="fs-5 fw-bold">
                                Total
                            </span>

                            <strong class="fs-5 text-primary">
                                ₹{{ number_format(
                                    $order->total,
                                    2
                                ) }}
                            </strong>
                        </div>

                        <div class="small text-muted mb-3">
                            <div class="mb-1">
                                <strong>Order placed:</strong>

                                {{ optional(
                                    $order->placed_at
                                    ?? $order->created_at
                                )->format('d M Y, h:i A') }}
                            </div>

                            <div>
                                <strong>Payment method:</strong>

                                {{ ucfirst(
                                    $order->payment_method
                                    ?? 'razorpay'
                                ) }}
                            </div>
                        </div>

                           @if(
    in_array(
        $order->payment_status,
        ['pending', 'failed'],
        true
    )
    && $order->status !== 'cancelled'
)
    <a
        href="{{ route('payments.show', $order) }}"
        class="btn btn-primary w-100 mb-3"
    >
        Pay Now with Razorpay
    </a>
@endif


                        @if($canCancel)
                            <button
                                type="button"
                                class="btn btn-outline-danger w-100"
                                data-bs-toggle="modal"
                                data-bs-target="#cancel-order-modal"
                            >
                                Cancel Order
                            </button>
                        @elseif($order->status === 'cancelled')
                            <div class="alert alert-danger mb-0">
                                <strong>Order cancelled</strong>

                                @if($order->cancelled_at)
                                    <div class="small mt-1">
                                        {{ $order->cancelled_at
                                            ->format('d M Y, h:i A') }}
                                    </div>
                                @endif

                                @if($order->cancellation_reason)
                                    <div class="small mt-1">
                                        Reason:
                                        {{ $order->cancellation_reason }}
                                    </div>
                                @endif
                            </div>
                        @elseif($order->payment_status === 'paid')
                            <div class="alert alert-info mb-0">
                                Paid order cancellation will require
                                Razorpay refund processing.
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Cancellation modal --}}
    @if($canCancel)
        <div
            class="modal fade"
            id="cancel-order-modal"
            tabindex="-1"
            aria-hidden="true"
        >
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0">
                    <form
                        action="{{ route(
                            'orders.cancel',
                            $order
                        ) }}"
                        method="POST"
                        id="cancel-order-form"
                    >
                        @csrf

                        <div class="modal-header">
                            <h5 class="modal-title fw-bold">
                                Cancel Order
                            </h5>

                            <button
                                type="button"
                                class="btn-close"
                                data-bs-dismiss="modal"
                                aria-label="Close"
                            ></button>
                        </div>

                        <div class="modal-body">
                            <div class="alert alert-warning">
                                Cancelling this order will restore
                                its product stock.
                            </div>

                            <label
                                for="reason"
                                class="form-label"
                            >
                                Cancellation Reason
                            </label>

                            <textarea
                                name="reason"
                                id="reason"
                                class="form-control"
                                rows="3"
                                maxlength="255"
                                placeholder="Optional"
                            ></textarea>
                        </div>

                        <div class="modal-footer">
                            <button
                                type="button"
                                class="btn btn-light"
                                data-bs-dismiss="modal"
                            >
                                Keep Order
                            </button>

                            <button
                                type="submit"
                                class="btn btn-danger"
                                id="cancel-order-button"
                            >
                                Confirm Cancellation
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('styles')
    <style>
        .order-summary {
            top: 20px;
        }

        @media (max-width: 991.98px) {
            .order-summary {
                position: static !important;
            }
        }
    </style>
@endpush

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById(
                'cancel-order-form'
            );

            const button = document.getElementById(
                'cancel-order-button'
            );

            if (!form || !button) {
                return;
            }

            form.addEventListener('submit', function () {
                button.disabled = true;
                button.innerText = 'Cancelling...';
            });
        });
    </script>
@endpush