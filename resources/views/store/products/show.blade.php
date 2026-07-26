@extends('store.layouts.app')

@section('title', $product->name)

@section('content')
<div class="container py-5">
    <div class="row g-5 align-items-center">

        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <img
                    src="{{ $product->image_url }}"
                    alt="{{ $product->name }}"
                    class="img-fluid rounded"
                    style="width: 100%; height: 450px; object-fit: cover;"
                >
            </div>
        </div>

        <div class="col-md-6">
            <h1 class="fw-bold mb-3">
                {{ $product->name }}
            </h1>

            <p class="text-muted">
                {{ $product->description }}
            </p>

            <h2 class="text-primary fw-bold mb-3">
                ₹{{ number_format((float) $product->price, 2) }}
            </h2>

            @if($product->stock > 0)
                <p>
                    <span class="badge bg-success">
                        In Stock: {{ $product->stock }}
                    </span>
                </p>
            @else
                <p>
                    <span class="badge bg-danger">
                        Out of Stock
                    </span>
                </p>
            @endif

            @auth
                @if($product->stock > 0)
                    <form
                        action="{{ route('cart.items.store') }}"
                        method="POST"
                        class="mt-4"
                    >
                        @csrf

                        <input
                            type="hidden"
                            name="product_id"
                            value="{{ $product->id }}"
                        >

                        <div class="mb-3">
                            <label
                                for="quantity"
                                class="form-label"
                            >
                                Quantity
                            </label>

                            <input
                                type="number"
                                name="quantity"
                                id="quantity"
                                class="form-control"
                                value="{{ old('quantity', 1) }}"
                                min="1"
                                max="{{ min(10, $product->stock) }}"
                                style="max-width: 140px;"
                                required
                            >
                        </div>

                        <button
                            type="submit"
                            class="btn btn-primary btn-lg"
                        >
                            Add to Cart
                        </button>
                    </form>
                @else
                    <button
                        type="button"
                        class="btn btn-secondary btn-lg"
                        disabled
                    >
                        Out of Stock
                    </button>
                @endif
            @else
                <div class="alert alert-warning mt-4">
                    Please login to add products to your cart.
                </div>

                <a
                    href="{{ route('login') }}"
                    class="btn btn-dark btn-lg"
                >
                    Login to Purchase
                </a>
            @endauth

            <a
                href="{{ route('home') }}"
                class="btn btn-outline-secondary btn-lg ms-2"
            >
                Continue Shopping
            </a>
        </div>
    </div>
</div>
@endsection