@extends('layouts.storefront')

@section('title', 'Checkout Pesanan - ' . ($siteSettings['site_name'] ?? 'Cipta Jaya Printing'))

@section('content')
    <div class="mx-auto max-w-7xl px-4 pb-24 pt-5 lg:pb-10">
        {{-- Breadcrumbs --}}
        <nav aria-label="Breadcrumb" class="mb-4 flex flex-wrap items-center gap-x-1.5 text-xs text-stone-500">
            <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center hover:text-ink hover:underline">Beranda</a>
            <span>/</span>
            <a href="{{ route('cart.index') }}" class="inline-flex min-h-11 items-center hover:text-ink hover:underline">Keranjang</a>
            <span>/</span>
            <span class="font-semibold text-stone-800">Checkout</span>
        </nav>

        <x-order-stepper :current="2" />

        <h1 class="mb-5 text-xl font-extrabold text-stone-900 sm:text-2xl">Checkout Pesanan</h1>

        @if ($errors->any())
            <div role="alert" class="mb-5 rounded-xl border border-magenta bg-magenta-tint p-4 text-sm text-magenta-deep">
                <p class="font-bold">Pesanan belum dibuat. Periksa lagi:</p>
                <ul class="mt-1 list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @php
            $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
            $selectedPayment = old('payment_method');
            $singleBranch = $branches->count() === 1 ? $branches->first() : null;
        @endphp

        <form
            method="POST"
            action="{{ route('checkout.store') }}"
            x-data="{ paymentMethod: @js($selectedPayment), loading: false }"
            x-on:submit="loading = true"
            x-on:pageshow.window="loading = false"
            class="grid gap-6 lg:grid-cols-12"
        >
            @csrf

            <div class="space-y-6 lg:col-span-7">
                {{-- 1. Tempat pengambilan --}}
                <section aria-labelledby="pickup-heading" class="rounded-2xl border border-stone-200 bg-white p-5">
                    <h2 id="pickup-heading" class="text-base font-extrabold text-stone-900">1. Ambil di toko</h2>
                    <p class="mt-1 text-sm text-stone-600">Toko tidak melayani antar. Pesanan diambil langsung di toko, tanpa ongkos kirim.</p>

                    @if ($singleBranch)
                        <input type="hidden" name="branch_id" value="{{ $singleBranch->id }}">
                        <div class="mt-3 rounded-xl border border-stone-300 bg-paper p-3.5 text-sm">
                            <p class="font-bold text-stone-900">{{ $singleBranch->name }}</p>
                            <p class="mt-0.5 text-stone-700">{{ $singleBranch->address }}</p>
                            @if ($singleBranch->operational_hours)
                                <p class="mt-0.5 text-xs text-stone-600">{{ $singleBranch->operational_hours }}</p>
                            @endif
                        </div>
                    @else
                        <fieldset class="mt-3 space-y-2.5">
                            <legend class="sr-only">Pilih tempat pengambilan</legend>
                            @foreach ($branches as $branch)
                                <label for="branch-{{ $branch->id }}" class="flex min-h-11 cursor-pointer items-start gap-3 rounded-xl border border-stone-400 p-3.5 text-sm hover:border-ink has-[:checked]:border-ink has-[:checked]:bg-paper">
                                    <input id="branch-{{ $branch->id }}" type="radio" name="branch_id" value="{{ $branch->id }}" @checked((int) old('branch_id', $branches->first()?->id) === $branch->id) class="mt-1 h-4 w-4 accent-ink">
                                    <span>
                                        <span class="block font-bold text-stone-900">{{ $branch->name }}</span>
                                        <span class="mt-0.5 block text-stone-700">{{ $branch->address }}</span>
                                        <span class="mt-0.5 block text-xs text-stone-600">{{ $branch->operational_hours }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </fieldset>
                    @endif
                </section>

                {{-- 2. Cara bayar --}}
                <fieldset class="rounded-2xl border border-stone-200 bg-white p-5" @error('payment_method') aria-describedby="payment_method-error" @enderror>
                    <legend class="px-1 text-base font-extrabold text-stone-900">2. Cara bayar</legend>

                    @if ($downPayment)
                        <p class="mt-2 rounded-xl border border-ink bg-paper p-3.5 text-sm text-ink">
                            Pesanan ini berisi produk yang dikerjakan bersama mitra percetakan, jadi perlu
                            <strong>DP {{ \App\Models\Order::DOWN_PAYMENT_PERCENT }}% sebesar <span class="tabular">{{ $rupiah($downPayment) }}</span></strong>.
                            Pesanan mulai dikerjakan setelah DP masuk. Sisanya, <span class="tabular">{{ $rupiah((int) $cart['subtotal'] - $downPayment) }}</span>, dibayar saat mengambil.
                        </p>
                    @endif

                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <label for="pay-cash" class="flex min-h-11 cursor-pointer items-start gap-3 rounded-xl border p-3.5 text-sm" :class="paymentMethod === 'cash' ? 'border-ink bg-paper ring-1 ring-ink' : 'border-stone-400 bg-white'">
                            <input id="pay-cash" type="radio" name="payment_method" value="cash" x-model="paymentMethod" required class="mt-1 h-4 w-4 accent-ink">
                            <span>
                                <span class="block font-bold text-stone-900">Tunai di toko</span>
                                <span class="mt-0.5 block text-stone-600">
                                    @if ($downPayment)
                                        Bayar DP tunai di toko dulu, sisanya saat mengambil.
                                    @else
                                        Pesanan langsung masuk antrean. Bayar saat mengambil.
                                    @endif
                                </span>
                            </span>
                        </label>

                        <label for="pay-online" class="flex min-h-11 cursor-pointer items-start gap-3 rounded-xl border p-3.5 text-sm" :class="paymentMethod === 'online' ? 'border-ink bg-paper ring-1 ring-ink' : 'border-stone-400 bg-white'">
                            <input id="pay-online" type="radio" name="payment_method" value="online" x-model="paymentMethod" required class="mt-1 h-4 w-4 accent-ink">
                            <span>
                                <span class="block font-bold text-stone-900">Online</span>
                                <span class="mt-0.5 block text-stone-600">
                                    {{ \App\Services\PaymentGateway::isSimulation() ? 'Mode demo: pembayaran disimulasikan, tidak ada uang yang ditarik.' : 'QRIS, virtual account, atau e-wallet lewat Xendit.' }}
                                    {{ $downPayment ? 'Bisa bayar DP dulu.' : 'Pesanan dikerjakan setelah lunas.' }}
                                </span>
                            </span>
                        </label>
                    </div>

                    @error('payment_method')
                        <p id="payment_method-error" class="mt-2 text-sm font-semibold text-magenta-deep">{{ $message }}</p>
                    @enderror
                </fieldset>

                {{-- 3. Data pemesan --}}
                <fieldset class="space-y-4 rounded-2xl border border-stone-200 bg-white p-5">
                    <legend class="px-1 text-base font-extrabold text-stone-900">3. Data pemesan</legend>

                    <div>
                        <label for="recipient_name" class="block text-sm font-bold text-stone-800">Nama <span aria-hidden="true" class="text-magenta-deep">*</span></label>
                        <input
                            id="recipient_name" type="text" name="recipient_name" required autocomplete="name" enterkeyhint="next"
                            value="{{ old('recipient_name', $user->name) }}"
                            @error('recipient_name') aria-invalid="true" @enderror
                            class="mt-1 h-11 w-full rounded-lg border border-stone-500 px-3.5 text-sm text-stone-900 focus:border-ink"
                        >
                    </div>

                    <div>
                        <label for="recipient_phone" class="block text-sm font-bold text-stone-800">Nomor HP / WhatsApp <span aria-hidden="true" class="text-magenta-deep">*</span></label>
                        <input
                            id="recipient_phone" type="tel" name="recipient_phone" required autocomplete="tel" inputmode="tel" enterkeyhint="next"
                            value="{{ old('recipient_phone') }}" placeholder="081234567890"
                            aria-describedby="recipient_phone-hint"
                            @error('recipient_phone') aria-invalid="true" @enderror
                            class="mt-1 h-11 w-full rounded-lg border border-stone-500 px-3.5 text-sm text-stone-900 focus:border-ink"
                        >
                        <p id="recipient_phone-hint" class="mt-1 text-xs text-stone-600">Toko menghubungi nomor ini kalau pesanan sudah siap diambil.</p>
                    </div>

                    <div>
                        <label for="customer_notes" class="block text-sm font-bold text-stone-800">Catatan (opsional)</label>
                        <textarea
                            id="customer_notes" name="customer_notes" rows="2" maxlength="500"
                            placeholder="Contoh: diambil sore setelah jam kerja"
                            class="mt-1 w-full rounded-lg border border-stone-500 px-3.5 py-2.5 text-sm text-stone-900 focus:border-ink"
                        >{{ old('customer_notes') }}</textarea>
                    </div>
                </fieldset>
            </div>

            {{-- Right Column: Ringkasan Pesanan --}}
            <aside class="lg:col-span-5">
                <div class="sticky top-20 rounded-2xl border border-stone-200 bg-white p-5">
                    <h2 class="text-base font-extrabold text-stone-900">Ringkasan Pesanan ({{ $cart['item_count'] }} Item)</h2>

                    <ul class="mt-4 divide-y divide-stone-100">
                        @foreach ($cart['items'] as $item)
                            <li class="py-3 text-xs">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <p class="font-bold text-stone-900">{{ $item['product_name'] }}</p>
                                        <p class="mt-0.5 text-stone-600">
                                            {{ $item['variant_name'] }}
                                            &bull; {{ $item['qty'] }} {{ $item['pricing_type'] === 'meteran' ? 'pcs (' . number_format($item['area'], 2) . ' m²/pcs)' : $item['unit_label'] }}
                                        </p>
                                        <p class="mt-0.5 {{ $item['design_file_name'] || ! $item['requires_design_file'] ? 'text-stone-700' : 'font-semibold text-magenta-deep' }}">
                                            {{ $item['design_file_name'] ? 'File: ' . $item['design_file_name'] : ($item['requires_design_file'] ? 'File menyusul (Menunggu File)' : 'Tidak perlu file desain') }}
                                            @if ($item['design_file_name'] && $item['design_page_count'])
                                                ({{ $item['design_page_count'] }} halaman)
                                            @endif
                                        </p>
                                    </div>
                                    <span class="shrink-0 font-bold text-stone-900">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</span>
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    <dl class="mt-3 space-y-2 border-t border-stone-200 pt-3 text-sm">
                        <div class="flex items-center justify-between border-t border-stone-100 pt-3">
                            <dt class="font-extrabold text-stone-900">Total</dt>
                            <dd class="tabular text-xl font-extrabold text-ink">{{ $rupiah((int) $cart['subtotal']) }}</dd>
                        </div>
                        @if ($downPayment)
                            <div class="flex items-center justify-between text-stone-700">
                                <dt>DP {{ \App\Models\Order::DOWN_PAYMENT_PERCENT }}% sebelum dikerjakan</dt>
                                <dd class="tabular font-bold text-ink">{{ $rupiah($downPayment) }}</dd>
                            </div>
                            <div class="flex items-center justify-between text-stone-700">
                                <dt>Sisa saat mengambil</dt>
                                <dd class="tabular font-bold text-ink">{{ $rupiah((int) $cart['subtotal'] - $downPayment) }}</dd>
                            </div>
                        @endif
                    </dl>

                    @if ($cart['has_missing_files'])
                        <p class="mt-3 rounded-xl border border-stone-400 bg-paper p-3 text-sm text-ink">
                            Ada item yang belum punya file desain. Pesanan berstatus <strong>Menunggu File</strong> sampai filenya diunggah di halaman pesanan.
                        </p>
                    @endif

                    <button type="submit" x-bind:disabled="loading" x-bind:aria-busy="loading" class="mt-5 inline-flex h-12 w-full items-center justify-center rounded-xl bg-magenta px-4 text-sm font-bold text-white hover:bg-magenta-deep disabled:opacity-70 cursor-pointer">
                        <span x-show="! loading">Buat pesanan</span>
                        <span x-show="loading" x-cloak>Membuat pesanan...</span>
                    </button>
                </div>
            </aside>
        </form>
    </div>
@endsection
