<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     */
    public function store(RegisterRequest $request, CartService $cartService): RedirectResponse
    {
        $guestCart = (array) $request->session()->pull(CartService::SESSION_KEY, []);
        $validated = $request->validated();

        $user = new User([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);
        $user->role = User::ROLE_CUSTOMER;
        $user->save();

        if ($guestCart !== []) {
            $cartService->mergeGuestCart($user, $guestCart);
        }

        event(new Registered($user));

        Auth::login($user);

        // Verifikasi email tidak wajib untuk pesan, jadi pelanggan langsung lanjut belanja.
        $target = $guestCart !== [] ? route('cart.index', absolute: false) : route('home', absolute: false);

        return redirect()->intended($target)->with(
            'success',
            "Akun dibuat. Link verifikasi sudah dikirim ke {$user->email}. Verifikasi supaya bisa reset kata sandi dan menerima receipt.",
        );
    }
}
