<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\Branch;
use App\Services\CartService;
use App\Services\CheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function create(Request $request, CartService $cartService): View|RedirectResponse
    {
        $cart = $cartService->getDetailedCart($request->user());

        if ($cart['items'] === []) {
            return redirect()
                ->route('cart.index')
                ->with('error', 'Keranjang belanja Anda masih kosong.');
        }

        $branches = Branch::active()->get();

        return view('storefront.checkout', [
            'cart' => $cart,
            'branches' => $branches,
            'user' => $request->user(),
        ]);
    }

    public function store(CheckoutRequest $request, CheckoutService $checkoutService): RedirectResponse
    {
        $order = $checkoutService->placeOrder($request->user(), $request->validated());

        return redirect()
            ->route('orders.show', $order)
            ->with('order_created', true);
    }
}
