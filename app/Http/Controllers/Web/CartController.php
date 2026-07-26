<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\CartService;
use DomainException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class CartController extends Controller
{
    public function __construct(
        private readonly CartService $cartService
    ) {
    }

    public function index(Request $request): View
    {
        $cart = $this->cartService->getCart(
            $request->user()
        );

        return view('store.cart.index', [
            'cart' => $cart,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => [
                'required',
                'integer',
                'exists:products,id',
            ],

            'quantity' => [
                'required',
                'integer',
                'min:1',
                'max:10',
            ],
        ]);

        try {
            $this->cartService->addItem(
                $request->user(),
                (int) $validated['product_id'],
                (int) $validated['quantity']
            );

            return redirect()
                ->route('cart.index')
                ->with(
                    'success',
                    'Product added to cart successfully.'
                );
        } catch (DomainException $exception) {
            return back()
                ->withInput()
                ->with(
                    'error',
                    $exception->getMessage()
                );
        } catch (ModelNotFoundException) {
            return back()->with(
                'error',
                'Product not found.'
            );
        } catch (Throwable $exception) {
            report($exception);

            return back()->with(
                'error',
                'Unable to add product to cart.'
            );
        }
    }

    public function update(
        Request $request,
        int $cartItem
    ): RedirectResponse {
        $validated = $request->validate([
            'quantity' => [
                'required',
                'integer',
                'min:1',
                'max:10',
            ],
        ]);

        try {
            $this->cartService->updateItem(
                $request->user(),
                $cartItem,
                (int) $validated['quantity']
            );

            return redirect()
                ->route('cart.index')
                ->with(
                    'success',
                    'Cart quantity updated successfully.'
                );
        } catch (DomainException $exception) {
            return back()->with(
                'error',
                $exception->getMessage()
            );
        } catch (ModelNotFoundException) {
            return back()->with(
                'error',
                'Cart item not found.'
            );
        } catch (Throwable $exception) {
            report($exception);

            return back()->with(
                'error',
                'Unable to update cart item.'
            );
        }
    }

    public function destroy(
        Request $request,
        int $cartItem
    ): RedirectResponse {
        try {
            $this->cartService->removeItem(
                $request->user(),
                $cartItem
            );

            return redirect()
                ->route('cart.index')
                ->with(
                    'success',
                    'Cart item removed successfully.'
                );
        } catch (ModelNotFoundException) {
            return back()->with(
                'error',
                'Cart item not found.'
            );
        } catch (Throwable $exception) {
            report($exception);

            return back()->with(
                'error',
                'Unable to remove cart item.'
            );
        }
    }

    public function clear(Request $request): RedirectResponse
    {
        try {
            $this->cartService->clearCart(
                $request->user()
            );

            return redirect()
                ->route('cart.index')
                ->with(
                    'success',
                    'Cart cleared successfully.'
                );
        } catch (Throwable $exception) {
            report($exception);

            return back()->with(
                'error',
                'Unable to clear cart.'
            );
        }
    }
}