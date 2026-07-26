<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\EmptyCartException;
use App\Exceptions\InsufficientStockException;
use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Http\Requests\StoreAddressRequest;
use App\Models\Address;
use App\Models\Cart;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;




class CheckoutController extends Controller
{
    /**
     * Display checkout page.
     */
    public function index(
        Request $request
    ): View|RedirectResponse {
        $user = $request->user();

        if (! $user) {
            return redirect()
                ->route('login')
                ->with(
                    'error',
                    'Please login to continue checkout.'
                );
        }

        $cart = Cart::query()
            ->with([
                'items.product',
            ])
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->first();

        if (! $cart || $cart->items->isEmpty()) {
            return redirect()
                ->route('cart.index')
                ->with('error', 'Your cart is empty.');
        }

        $addresses = Address::query()
            ->where('user_id', $user->id)
            ->orderByDesc('is_default')
            ->latest()
            ->get();

        /*
         * Checkout page ka amount server-side calculate hoga.
         */
        $subtotal = $cart->items->sum(
            function ($item): float {
                return (float) $item->price
                    * (int) $item->quantity;
            }
        );

        $subtotal = round($subtotal, 2);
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

        $grandTotal = round(
            $taxableAmount
            + $tax
            + $shippingCharge,
            2
        );

        /*
         * Duplicate form submission protection.
         */
        $idempotencyKey = (string) Str::uuid();

        return view('store.checkout.index', compact(
            'cart',
            'addresses',
            'subtotal',
            'shippingCharge',
            'tax',
            'discount',
            'grandTotal',
            'idempotencyKey',
        ));
    }

    /**
     * Save a new checkout address.
     */
    public function storeAddress(
        StoreAddressRequest $request
    ): RedirectResponse {
        $user = $request->user();

        if (! $user) {
            return redirect()
                ->route('login')
                ->with(
                    'error',
                    'Please login to add an address.'
                );
        }

        DB::transaction(function () use ($request, $user) {
            $validated = $request->validated();

            $hasAddress = Address::query()
                ->where('user_id', $user->id)
                ->exists();

            /*
             * First address automatically default hoga.
             */
            $makeDefault = ! $hasAddress
                || $request->boolean('is_default');

            if ($makeDefault) {
                Address::query()
                    ->where('user_id', $user->id)
                    ->update([
                        'is_default' => false,
                    ]);
            }

            Address::create([
                'user_id' => $user->id,

                'address_type' =>
                    $validated['address_type'],

                'full_name' =>
                    $validated['full_name'],

                'phone' =>
                    $validated['phone'],

                'address_line_1' =>
                    $validated['address_line_1'],

                'address_line_2' =>
                    $validated['address_line_2'] ?? null,

                'landmark' =>
                    $validated['landmark'] ?? null,

                'city' =>
                    $validated['city'],

                'state' =>
                    $validated['state'],

                'postal_code' =>
                    $validated['postal_code'],

                'country' =>
                    $validated['country'] ?? 'India',

                'is_default' =>
                    $makeDefault,
            ]);
        });

        return redirect()
            ->route('checkout.index')
            ->with(
                'success',
                'Delivery address added successfully.'
            );
    }

    /**
     * Place a new order.
     */
    public function placeOrder(
    CheckoutRequest $request,
    OrderService $orderService
): RedirectResponse {
    try {
        $order = $orderService->placeOrder(
            $request->user()->id,
            $request->validated()
        );

        return redirect()
            ->route('orders.success', $order)
            ->with(
                'success',
                'Order created successfully. Payment is pending.'
            );
    } catch (
        EmptyCartException
        | InsufficientStockException $exception
    ) {
        return redirect()
            ->route('checkout.index')
            ->with(
                'error',
                $exception->getMessage()
            );
    } catch (Throwable $exception) {
        Log::error('Order placement failed.', [
        'user_id' => $request->user()?->id,
        'message' => $exception->getMessage(),
        'file' => $exception->getFile(),
        'line' => $exception->getLine(),
        'exception' => $exception,
        ]);

    return redirect()
        ->route('checkout.index')
        ->with(
            'error',
            $exception->getMessage()
        );
    }
}
    /**
     * Display order-created page.
     */
    public function success(
        Request $request,
        Order $order
    ): View {
        abort_unless(
            (int) $order->user_id
                === (int) $request->user()->id,
            403,
            'You are not authorized to view this order.'
        );

        $order->load([
            'items',
            'address',
        ]);

        return view(
            'store.checkout.success',
            compact('order')
        );
    }
}