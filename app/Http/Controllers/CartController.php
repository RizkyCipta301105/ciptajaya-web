<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddToCartRequest;
use App\Http\Requests\UpdateCartItemRequest;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Request $request, CartService $cartService): View
    {
        $cart = $cartService->getDetailedCart($request->user());

        return view('storefront.cart', [
            'cart' => $cart,
        ]);
    }

    public function store(AddToCartRequest $request, CartService $cartService): RedirectResponse
    {
        $cartService->addItem(
            $request->user(),
            $request->validated(),
            $request->file('design_file'),
        );

        return redirect()
            ->route('cart.index')
            ->with('success', 'Produk berhasil ditambahkan ke keranjang belanja.');
    }

    public function update(UpdateCartItemRequest $request, string $itemKey, CartService $cartService): RedirectResponse
    {
        $validated = $request->validated();

        $cartService->updateItem(
            $request->user(),
            $itemKey,
            (int) $validated['qty'],
            $validated['notes'] ?? null,
        );

        return redirect()
            ->route('cart.index')
            ->with('success', 'Keranjang belanja berhasil diperbarui.');
    }

    public function destroy(Request $request, string $itemKey, CartService $cartService): RedirectResponse
    {
        $cartService->removeItem($request->user(), $itemKey);

        return redirect()
            ->route('cart.index')
            ->with('success', 'Item telah dihapus dari keranjang.');
    }
}
