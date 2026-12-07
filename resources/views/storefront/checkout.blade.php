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
            <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-800">
                <p class="font-bold">Periksa kembali data checkout Anda:</p>
                <ul class="mt-1 list-disc pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            method="POST"
            action="{{ route('checkout.store') }}"
            x-data="{ deliveryMethod: @js(old('delivery_method', 'pickup')) }"
            class="grid gap-6 lg:grid-cols-12"
        >
            @csrf

            <div class="space-y-6 lg:col-span-7">
                {{-- 1. Metode Pengambilan / Pengiriman --}}
                <fieldset class="rounded-2xl border border-stone-200 bg-white p-5 shadow-xs">
                    <legend class="px-1 text-base font-extrabold text-stone-900">1. Metode Pengambilan / Pengiriman</legend>

                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <label
                            for="delivery-pickup"
                            :class="deliveryMethod === 'pickup' ? 'border-ink bg-paper ring-1 ring-ink' : 'border-stone-200 bg-white'"
                            class="flex items-start gap-2.5 rounded-xl border p-3.5 text-xs cursor-pointer"
                        >
                            <input id="delivery-pickup" type="radio" name="delivery_method" value="pickup" x-model="deliveryMethod" class="mt-0.5">
                            <div>
                                <span class="block text-sm font-bold text-stone-900">Ambil di toko</span>
                                <span class="mt-0.5 block text-stone-600">Gratis ongkir. Ambil langsung di toko.</span>
                            </div>
                        </label>

                        <label
                            for="delivery-shipping"
                            :class="deliveryMethod === 'delivery' ? 'border-ink bg-paper ring-1 ring-ink' : 'border-stone-200 bg-white'"
                            class="flex items-start gap-2.5 rounded-xl border p-3.5 text-xs cursor-pointer"
                        >
                            <input id="delivery-shipping" type="radio" name="delivery_method" value="delivery" x-model="deliveryMethod" class="mt-0.5">
                            <div>
                                <span class="block text-sm font-bold text-stone-900">Kirim ke Alamat</span>
                                <span class="mt-0.5 block text-stone-600">Kurir lokal/ekspedisi. Ongkir dikonfirmasi via WhatsApp.</span>
                            </div>
                        </label>
                    </div>

                    {{-- Pilihan Cabang saat Pickup --}}
                    <div x-show="deliveryMethod === 'pickup'" class="mt-4 space-y-2.5 border-t border-stone-100 pt-4">
                        <p class="text-xs font-bold text-stone-700">Tempat pengambilan</p>
                        @foreach ($branches as $index => $branch)
                            <label
                                for="branch-{{ $branch->id }}"
                                class="flex items-start gap-2.5 rounded-xl border border-stone-200 p-3 text-xs hover:border-ink cursor-pointer"
                            >
                                <input
                                    id="branch-{{ $branch->id }}"
                                    type="radio"
                                    name="branch_id"
                                    value="{{ $branch->id }}"
                                    @checked((int) old('branch_id', $branches->first()?->id) === $branch->id)
                                    class="mt-0.5"
                                >
                                <div>
                                    <span class="block text-sm font-bold text-stone-900">{{ $branch->name }}</span>
                                    <span class="mt-0.5 block text-stone-600">{{ $branch->address }}</span>
                                    <span class="mt-0.5 block text-xs text-stone-500">{{ $branch->operational_hours }}</span>
                                </div>
                            </label>
                        @endforeach
                    </div>

                    {{-- Info Ongkir saat Delivery --}}
                    <div x-show="deliveryMethod === 'delivery'" style="display: none;" class="mt-4 rounded-xl border border-stone-300 bg-paper p-3.5 text-xs text-ink">
                        <strong>Catatan Ongkos Kirim:</strong> Ongkir belum dihitung otomatis. <strong>Ongkir dikonfirmasi via WhatsApp</strong> oleh toko setelah melihat ukuran dan berat pesanan.
                    </div>
                </fieldset>

                {{-- 2. Data Penerima & Alamat --}}
                <fieldset class="space-y-4 rounded-2xl border border-stone-200 bg-white p-5 shadow-xs">
                    <legend class="px-1 text-base font-extrabold text-stone-900">2. Data Penerima</legend>

                    <div>
                        <label for="recipient_name" class="block text-xs font-bold text-stone-700">Nama Penerima <span aria-hidden="true" class="text-magenta">*</span></label>
                        <input
                            id="recipient_name"
                            type="text"
                            name="recipient_name"
                            value="{{ old('recipient_name', $user->name) }}"
                            autocomplete="name"
                            enterkeyhint="next"
                            required
                            class="mt-1 w-full rounded-lg border border-stone-300 px-3.5 py-2.5 text-sm text-stone-900 focus:border-ink"
                        >
                    </div>

                    <div>
                        <label for="recipient_phone" class="block text-xs font-bold text-stone-700">Nomor HP / WhatsApp <span aria-hidden="true" class="text-magenta">*</span></label>
                        <input
                            id="recipient_phone"
                            type="tel"
                            name="recipient_phone"
                            value="{{ old('recipient_phone') }}"
                            autocomplete="tel"
                            inputmode="tel"
                            enterkeyhint="next"
                            required
                            placeholder="081234567890"
                            class="mt-1 w-full rounded-lg border border-stone-300 px-3.5 py-2.5 text-sm text-stone-900 focus:border-ink"
                        >
                    </div>

                    <div x-show="deliveryMethod === 'delivery'" style="display: none;">
                        <label for="shipping_address" class="block text-xs font-bold text-stone-700">Alamat Pengiriman Lengkap <span aria-hidden="true" class="text-magenta">*</span></label>
                        <textarea
                            id="shipping_address"
                            name="shipping_address"
                            rows="3"
                            autocomplete="street-address"
                            :required="deliveryMethod === 'delivery'"
                            placeholder="Jalan, nomor rumah/gedung, RT/RW, kelurahan, kecamatan, kota, dan kode pos..."
                            class="mt-1 w-full rounded-lg border border-stone-300 px-3.5 py-2.5 text-sm text-stone-900 focus:border-ink"
                        >{{ old('shipping_address') }}</textarea>
                    </div>

                    <div>
                        <label for="customer_notes" class="block text-xs font-bold text-stone-700">Catatan Tambahan Pesanan (Opsional)</label>
                        <textarea
                            id="customer_notes"
                            name="customer_notes"
                            rows="2"
                            placeholder="Contoh: jam pengambilan sore, atau patokan alamat pengiriman..."
                            class="mt-1 w-full rounded-lg border border-stone-300 px-3.5 py-2.5 text-sm text-stone-900 focus:border-ink"
                        >{{ old('customer_notes') }}</textarea>
                    </div>
                </fieldset>
            </div>

            {{-- Right Column: Ringkasan Pesanan --}}
            <aside class="lg:col-span-5">
                <div class="sticky top-20 rounded-2xl border border-stone-200 bg-white p-5 shadow-xs">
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
                                        <p class="mt-0.5 {{ $item['design_file_name'] ? 'text-emerald-700' : 'text-amber-700' }}">
                                            {{ $item['design_file_name'] ? 'File: ' . $item['design_file_name'] : 'File menyusul (Menunggu File)' }}
                                        </p>
                                    </div>
                                    <span class="shrink-0 font-bold text-stone-900">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</span>
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    <dl class="mt-3 space-y-2 border-t border-stone-200 pt-3 text-sm">
                        <div class="flex items-center justify-between text-stone-600">
                            <dt>Subtotal Cetak</dt>
                            <dd class="font-semibold text-stone-900">Rp {{ number_format($cart['subtotal'], 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex items-center justify-between text-stone-600">
                            <dt>Ongkos Kirim</dt>
                            <dd class="text-xs font-bold text-ink" x-text="deliveryMethod === 'pickup' ? 'Gratis (ambil di toko)' : 'Ongkir dikonfirmasi via WhatsApp'"></dd>
                        </div>
                        <div class="flex items-center justify-between border-t border-stone-100 pt-3">
                            <dt class="font-extrabold text-stone-900">Total Tagihan Awal</dt>
                            <dd class="text-xl font-extrabold text-ink">
                                Rp {{ number_format($cart['subtotal'], 0, ',', '.') }}
                            </dd>
                        </div>
                    </dl>

                    @if ($cart['has_missing_files'])
                        <p class="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">
                            Status pesanan akan menjadi <strong>Menunggu File</strong> karena ada item yang belum mengunggah file desain.
                        </p>
                    @endif

                    <button type="submit" class="mt-5 w-full rounded-xl bg-magenta px-4 py-3 text-sm font-bold text-white shadow-xs transition hover:bg-magenta-deep cursor-pointer">
                        Buat Pesanan Sekarang
                    </button>
                </div>
            </aside>
        </form>
    </div>
@endsection
