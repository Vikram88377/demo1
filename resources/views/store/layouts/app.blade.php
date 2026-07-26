```blade
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        @yield('title', 'Mini Commerce')
    </title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>
        body {
            background: #f6f7fb;
            min-height: 100vh;
        }

        .navbar-brand {
            font-weight: 700;
            letter-spacing: 0.4px;
        }

        .product-card {
            border: 0;
            border-radius: 16px;
            overflow: hidden;
            transition: 0.25s;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.10);
        }

        .product-image {
            width: 100%;
            height: 220px;
            object-fit: cover;
            background: #ffffff;
        }

        .price {
            font-size: 1.25rem;
            font-weight: 700;
        }

        .flash-message-wrapper {
            position: relative;
            z-index: 1050;
        }
    </style>

    @stack('styles')
</head>

<body>
    <nav class="navbar navbar-expand-lg bg-dark navbar-dark shadow-sm">
        <div class="container">
            <a
                class="navbar-brand"
                href="{{ route('home') }}"
            >
                MiniCommerce
            </a>

            <div class="ms-auto d-flex align-items-center gap-2">
                @auth
                    <a
                        href="{{ route('cart.index') }}"
                        class="btn btn-outline-warning btn-sm"
                    >
                        Cart
                    </a>

                    @if(Route::has('dashboard'))
                        <a
                            href="{{ route('dashboard') }}"
                            class="btn btn-outline-light btn-sm"
                        >
                            Dashboard
                        </a>
                    @endif

                    <form
                        action="{{ route('logout') }}"
                        method="POST"
                        class="d-inline"
                    >
                        @csrf

                        <button
                            type="submit"
                            class="btn btn-danger btn-sm"
                        >
                            Logout
                        </button>
                    </form>
                @else
                    <a
                        href="{{ route('login') }}"
                        class="btn btn-outline-light btn-sm"
                    >
                        Login
                    </a>

                    <a
                        href="{{ route('register') }}"
                        class="btn btn-warning btn-sm"
                    >
                        Register
                    </a>

                    <a
    href="{{ route('orders.index') }}"
    class="btn btn-outline-light btn-sm"
>
    My Orders
</a>
                @endauth
            </div>
        </div>
    </nav>

    <div class="container py-3 flash-message-wrapper">
        @if(session('success'))
            <div
                class="alert alert-success alert-dismissible fade show shadow-sm"
                role="alert"
            >
                {{ session('success') }}

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Close"
                ></button>
            </div>
        @endif

        @if(session('error'))
            <div
                class="alert alert-danger alert-dismissible fade show shadow-sm"
                role="alert"
            >
                {{ session('error') }}

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Close"
                ></button>
            </div>
        @endif

        @if(session('warning'))
            <div
                class="alert alert-warning alert-dismissible fade show shadow-sm"
                role="alert"
            >
                {{ session('warning') }}

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Close"
                ></button>
            </div>
        @endif

        @if($errors->any())
            <div
                class="alert alert-danger alert-dismissible fade show shadow-sm"
                role="alert"
            >
                <strong>Please fix the following errors:</strong>

                <ul class="mb-0 mt-2">
                    @foreach($errors->all() as $error)
                        <li>
                            {{ $error }}
                        </li>
                    @endforeach
                </ul>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Close"
                ></button>
            </div>
        @endif
    </div>

    <main>
        @yield('content')
    </main>

    <footer class="bg-dark text-light mt-5 py-4">
        <div class="container text-center">
            <small>
                &copy; {{ date('Y') }} MiniCommerce.
                All rights reserved.
            </small>
        </div>
    </footer>

    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
    ></script>

    @stack('scripts')
</body>
</html>
```
