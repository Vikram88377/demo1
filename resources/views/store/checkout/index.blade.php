@extends('store.layouts.app')

@section('title', 'Complete Payment - MiniCommerce')

@section('content')
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4 p-md-5">
                        <div class="text-center mb-5">
                            <div class="payment-icon mb-3">
                                ₹
                            </div>

                            <h1 class="fw-bold">
                                Complete Payment
                            </h1>

                            <p class="text-muted mb-0">
                                Secure payment powered by Razorpay
                            </p>
                        </div>

                        <div class="bg-light rounded p-4 mb-4">
                            <div
                                class="d-flex justify-content-between mb-3"
                            >
                                <span>Order Number</span>

                                <strong>
                                    {{ $order->order_number }}
                                </strong>
                            </div>

                            <div
                                class="d-flex justify-content-between mb-3"
                            >
                                <span>Products</span>

                                <strong>
                                    {{ $order->items->count() }}
                                </strong>
                            </div>

                            <div
                                class="d-flex justify-content-between mb-3"
                            >
                                <span>Total Quantity</span>

                                <strong>
                                    {{ $order->items->sum('quantity') }}
                                </strong>
                            </div>

                            <hr>

                            <div
                                class="d-flex justify-content-between"
                            >
                                <span class="fs-5 fw-bold">
                                    Payable Amount
                                </span>

                                <strong class="fs-4 text-primary">
                                    ₹{{ number_format(
                                        $order->total,
                                        2
                                    ) }}
                                </strong>
                            </div>
                        </div>

                        <div
                            id="payment-error"
                            class="alert alert-danger d-none"
                        ></div>

                        <button
                            type="button"
                            id="pay-now-button"
                            class="btn btn-primary btn-lg w-100"
                        >
                            Pay ₹{{ number_format(
                                $order->total,
                                2
                            ) }}
                        </button>

                        <a
                            href="{{ route(
                                'orders.show',
                                $order
                            ) }}"
                            class="btn btn-link w-100 mt-2"
                        >
                            Pay Later
                        </a>

                        <p class="text-muted small text-center mt-3 mb-0">
                            Do not refresh or close the browser while
                            payment verification is in progress.
                        </p>

                        <form
                            id="payment-verification-form"
                            action="{{ route(
                                'payments.verify',
                                $order
                            ) }}"
                            method="POST"
                            class="d-none"
                        >
                            @csrf

                            <input
                                type="hidden"
                                name="razorpay_order_id"
                                id="razorpay_order_id"
                            >

                            <input
                                type="hidden"
                                name="razorpay_payment_id"
                                id="razorpay_payment_id"
                            >

                            <input
                                type="hidden"
                                name="razorpay_signature"
                                id="razorpay_signature"
                            >
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .payment-icon {
            width: 80px;
            height: 80px;
            margin-inline: auto;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #e7f1ff;
            color: #0d6efd;
            font-size: 40px;
            font-weight: 700;
        }
    </style>
@endpush

@push('scripts')
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>

    <script>
        document.addEventListener(
            'DOMContentLoaded',
            function () {
                const payButton = document.getElementById(
                    'pay-now-button'
                );

                const errorBox = document.getElementById(
                    'payment-error'
                );

                const verificationForm =
                    document.getElementById(
                        'payment-verification-form'
                    );

                const checkoutData =
                    @json($checkoutData);

                const options = {
                    key: checkoutData.key,
                    amount: checkoutData.amount,
                    currency: checkoutData.currency,
                    name: checkoutData.name,
                    description:
                        checkoutData.description,

                    order_id:
                        checkoutData.razorpay_order_id,

                    prefill: checkoutData.prefill,
                    notes: checkoutData.notes,
                    theme: checkoutData.theme,

                    modal: {
                        confirm_close: true,

                        ondismiss: function () {
                            payButton.disabled = false;
                            payButton.innerText =
                                'Retry Payment';
                        }
                    },

                    handler: function (response) {
                        payButton.disabled = true;
                        payButton.innerText =
                            'Verifying Payment...';

                        document.getElementById(
                            'razorpay_order_id'
                        ).value =
                            response.razorpay_order_id;

                        document.getElementById(
                            'razorpay_payment_id'
                        ).value =
                            response.razorpay_payment_id;

                        document.getElementById(
                            'razorpay_signature'
                        ).value =
                            response.razorpay_signature;

                        verificationForm.submit();
                    }
                };

                const razorpayCheckout =
                    new Razorpay(options);

                razorpayCheckout.on(
                    'payment.failed',
                    function (response) {
                        payButton.disabled = false;
                        payButton.innerText =
                            'Retry Payment';

                        errorBox.classList.remove(
                            'd-none'
                        );

                        errorBox.innerText =
                            response.error.description
                            || 'Payment failed. Please try again.';
                    }
                );

                payButton.addEventListener(
                    'click',
                    function () {
                        errorBox.classList.add(
                            'd-none'
                        );

                        payButton.disabled = true;
                        payButton.innerText =
                            'Opening Razorpay...';

                        razorpayCheckout.open();

                        setTimeout(function () {
                            if (
                                payButton.innerText
                                === 'Opening Razorpay...'
                            ) {
                                payButton.disabled = false;
                                payButton.innerText =
                                    'Pay Now';
                            }
                        }, 1500);
                    }
                );
            }
        );
    </script>
@endpush