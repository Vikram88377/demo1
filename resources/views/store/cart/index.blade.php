@extends('store.layouts.app')

@section('title', 'Shopping Cart')

@section('content')
<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="fw-bold mb-1">
                Shopping Cart
            </h1>

            <p class="text-muted mb-0">
                Review and update your selected products.
            </p>
        </div>

        <a
            href="{{ route('home') }}"
            class="btn btn-outline-primary"
        >
            Continue Shopping
        </a>
    </div>

    @if($cart->items->isEmpty())
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
                <h3 class="mb-3">
                    Your cart is empty
                </h3>

                <p class="text-muted">
                    Add some products to continue shopping.
                </p>

                <a
                    href="{{ route('home') }}"
                    class="btn btn-primary"
                >
                    Browse Products
                </a>
            </div>
        </div>
    @else
        @php
            $subtotal = $cart->items->sum(function ($item) {
                return (float) $item->price
                    * (int) $item->quantity;
            });

            $totalQuantity = $cart->items->sum('quantity');
        @endphp

        <div class="row g-4">

            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">

                        @foreach($cart->items as $item)
                            <div
                                class="row align-items-center py-3
                                {{ !$loop->last ? 'border-bottom' : '' }}"
                            >
                                <div class="col-md-2 mb-3 mb-md-0">
                                    <img
                                        src="{{ $item->product->image_url }}"
                                        alt="{{ $item->product->name }}"
                                        class="img-fluid rounded"
                                        style="
                                            width: 100%;
                                            height: 90px;
                                            object-fit: cover;
                                        "
                                    >
                                </div>

                                <div class="col-md-4 mb-3 mb-md-0">
                                    <h5 class="mb-1">
                                        <a
                                            href="{{ route(
                                                'products.show',
                                                $item->product->slug
                                            ) }}"
                                            class="text-decoration-none text-dark"
                                        >
                                            {{ $item->product->name }}
                                        </a>
                                    </h5>

                                    <p class="text-muted mb-1">
                                        ₹{{ number_format(
                                            (float) $item->price,
                                            2
                                        ) }}
                                        each
                                    </p>

                                    <small class="text-muted">
                                        Available stock:
                                        {{ $item->product->stock }}
                                    </small>
                                </div>

                                <div class="col-md-3 mb-3 mb-md-0">
                                    <form
                                        action="{{ route(
                                            'cart.items.update',
                                            $item->id
                                        ) }}"
                                        method="POST"
                                        class="d-flex gap-2"
                                    >
                                        @csrf
                                        @method('PATCH')

                                        <input
                                            type="number"
                                            name="quantity"
                                            value="{{ $item->quantity }}"
                                            min="1"
                                            max="{{ min(
                                                10,
                                                $item->product->stock
                                            ) }}"
                                            class="form-control"
                                            required
                                        >

                                        <button
                                            type="submit"
                                            class="btn btn-outline-primary"
                                        >
                                            Update
                                        </button>
                                    </form>
                                </div>

                                <div class="col-md-2 text-md-end mb-3 mb-md-0">
                                    <strong>
                                        ₹{{ number_format(
                                            (float) $item->price
                                            * (int) $item->quantity,
                                            2
                                        ) }}
                                    </strong>
                                </div>

                                <div class="col-md-1 text-md-end">
                                    <form
                                        action="{{ route(
                                            'cart.items.destroy',
                                            $item->id
                                        ) }}"
                                        method="POST"
                                        onsubmit="
                                            return confirm(
                                                'Remove this product?'
                                            )
                                        "
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <button
                                            type="submit"
                                            class="btn btn-sm btn-outline-danger"
                                        >
                                            X
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach

                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">

                        <h4 class="fw-bold mb-4">
                            Cart Summary
                        </h4>

                        <div
                            class="d-flex justify-content-between mb-3"
                        >
                            <span>Products</span>
                            <strong>
                                {{ $cart->items->count() }}
                            </strong>
                        </div>

                        <div
                            class="d-flex justify-content-between mb-3"
                        >
                            <span>Total Quantity</span>
                            <strong>
                                {{ $totalQuantity }}
                            </strong>
                        </div>

                        <hr>

                        <div
                            class="d-flex justify-content-between mb-4"
                        >
                            <span class="fs-5">
                                Subtotal
                            </span>

                            <strong class="fs-5 text-primary">
                                ₹{{ number_format($subtotal, 2) }}
                            </strong>
                        </div>

                        {{-- <button
                            type="button"
                            class="btn btn-primary w-100 btn-lg"
                            disabled
                        >
                            Checkout Coming Next
                        </button> --}}


                        <a
    href="{{ route('checkout.index') }}"
    class="btn btn-primary w-100 btn-lg"
>
    Proceed to Checkout
</a>

                        <form
                            action="{{ route('cart.clear') }}"
                            method="POST"
                            class="mt-3"
                            onsubmit="
                                return confirm(
                                    'Are you sure you want to clear cart?'
                                )
                            "
                        >
                            @csrf
                            @method('DELETE')

                            <button
                                type="submit"
                                class="btn btn-outline-danger w-100"
                            >
                                Clear Cart
                            </button>
                        </form>

                    </div>
                </div>
            </div>

        </div>
    @endif
</div>
@endsection