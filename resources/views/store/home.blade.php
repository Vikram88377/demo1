@extends('store.layouts.app')

@section('title', 'Products - Mini Commerce')

@section('content')
    <section class="py-5 bg-white border-bottom">
        <div class="container text-center">
            <h1 class="fw-bold">
                Mini Commerce Store
            </h1>

            <p class="text-muted mb-4">
                Interview-focused Laravel e-commerce project
            </p>

            <form
                action="{{ route('home') }}"
                method="GET"
                class="row justify-content-center"
            >
                <div class="col-md-7 col-lg-5">
                    <div class="input-group">
                        <input
                            type="text"
                            name="search"
                            class="form-control"
                            placeholder="Search products..."
                            value="{{ request('search') }}"
                        >

                        <button
                            type="submit"
                            class="btn btn-dark"
                        >
                            Search
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </section>

    <section class="py-5">
        <div class="container">
            <div
                class="d-flex justify-content-between align-items-center mb-4"
            >
                <h2 class="h4 mb-0">
                    Available Products
                </h2>

                <span class="text-muted">
                    {{ $products->total() }} products
                </span>
            </div>

            <div class="row g-4">
                @forelse($products as $product)
                    <div class="col-sm-6 col-lg-3">
                        <div class="card product-card h-100 shadow-sm">
                            <img
                                src="{{ $product->image_url }}"
                                alt="{{ $product->name }}"
                                class="product-image"
                            >

                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title">
                                    {{ $product->name }}
                                </h5>

                                <p class="card-text text-muted small">
                                    {{ \Illuminate\Support\Str::limit(
                                        $product->description,
                                        70
                                    ) }}
                                </p>

                                <div class="mt-auto">
                                    <div
                                        class="d-flex justify-content-between align-items-center mb-3"
                                    >
                                        <span class="price">
                                            ₹{{ number_format(
                                                $product->price,
                                                2
                                            ) }}
                                        </span>

                                        @if($product->stock > 0)
                                            <span class="badge bg-success">
                                                {{ $product->stock }} left
                                            </span>
                                        @else
                                            <span class="badge bg-danger">
                                                Out of stock
                                            </span>
                                        @endif
                                    </div>

                                    <a
                                        href="{{ route(
                                            'products.show',
                                            $product->slug
                                        ) }}"
                                        class="btn btn-dark w-100"
                                    >
                                        View Product
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="alert alert-warning text-center">
                            No products found.
                        </div>
                    </div>
                @endforelse
            </div>

            <div class="mt-5">
                {{ $products->links() }}
            </div>
        </div>
    </section>
@endsection