@extends('layouts.storefront')

@section('title', 'Keranjang Belanja - ' . ($siteSettings['site_name'] ?? 'Cipta Jaya Printing'))

@section('content')
    <div class="mx-auto max-w-7xl px-4 pb-24 pt-5 lg:pb-10">
        {{-- Breadcrumbs --}}
        <nav aria-label="Breadcrumb" class="mb-4 flex flex-wrap items-center gap-x-1.5 text-xs text-stone-500">
            <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center hover:text-ink hover:underline">Beranda</a>
            <span>/</span>
            <span class="font-semibold text-stone-800">Keranjang Belanja</span>
        </nav>

        <x-order-stepper :current="1" />

        <div class="mb-5 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h1 class="text-xl font-extrabold text-stone-900 sm:text-2xl">Keranjang Belanja</h1>
                <p class="mt-0.5 text-sm text-stone-600">
                    @guest
                        Anda berbelanja sebagai tamu. Keranjang akan otomatis digabungkan saat masuk akun.
                    @else
                        Tinjau kembali spesifikasi cetak, jumlah, dan file desain sebelum checkout.
                    @endguest
                </p>
            </div>
            <a href="{{ route('catalog.index') }}" class="hidden rounded-lg border border-magenta px-4 py-2 text-xs font-bold text-magenta transition hover:bg-magenta hover:text-white sm:inline-flex">
                Pilih layanan lain
            </a>
        </div>

        @if ($errors->any())
            <div role="alert" class="mb-5 rounded-xl border border-magenta bg-magenta-tint p-3.5 text-sm text-magenta-deep">
                <ul class="list-disc pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($cart['items'] === [])
            <div class="rounded-2xl border border-stone-200 bg-white p-10 text-center shadow-xs">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-stone-100 text-stone-400">
                    <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2 9m12-9l2 9m-9 0h6" />
                    </svg>
                </div>
                <h2 class="mt-4 text-lg font-bold text-stone-900">Keranjang belanja masih kosong</h2>
                <p class="mt-1 text-sm text-stone-600">Pilih produk cetak satuan atau meteran terlebih dahulu untuk menghitung harga dan memesan.</p>
                <a href="{{ route('catalog.index') }}" class="mt-5 inline-flex h-11 items-center rounded-xl bg-ink px-5 text-sm font-bold text-white hover:bg-ink-deep">
                    Pilih layanan lain
                </a>
            </div>
        @else
            <div class="grid gap-6 lg:grid-cols-12">
                {{-- Left Column: Cart Items --}}
                <div class="space-y-4 lg:col-span-8">
                    @foreach ($cart['items'] as $item)
                        <article class="rounded-2xl border border-stone-200 bg-white p-4 shadow-xs sm:p-5">
                            <div class="flex gap-4">
                                <a href="{{ route('products.show', $item['product']) }}" class="h-20 w-20 shrink-0 overflow-hidden rounded-xl border border-stone-200 bg-stone-100 sm:h-24 sm:w-24">
                                    <img src="{{ $item['thumbnail'] }}" alt="{{ $item['product_name'] }}" width="96" height="96" onerror="this.onerror=null;this.src='/images/products/product-card.svg'" class="h-full w-full object-cover">
                                </a>

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <div>
                                            <a href="{{ route('products.show', $item['product']) }}" class="text-sm font-extrabold text-stone-900 hover:text-ink sm:text-base">
                                                {{ $item['product_name'] }}
                                            </a>
                                            @if ($item['variant_name'])
                                                <p class="mt-0.5 text-xs font-medium text-stone-600">Bahan: {{ $item['variant_name'] }}</p>
                                            @endif
                                        </div>
                                        <p class="whitespace-nowrap text-base font-extrabold text-ink">
                                            Rp {{ number_format($item['subtotal'], 0, ',', '.') }}
                                        </p>
                                    </div>

                                    <div class="mt-2 flex flex-wrap gap-2 text-xs text-stone-600">
                                        @if ($item['pricing_type'] === 'meteran')
                                            <span class="rounded bg-paper px-2 py-0.5 font-semibold text-ink">
                                                Ukuran: {{ number_format($item['length'], 2) }}m &times; {{ number_format($item['width'], 2) }}m ({{ number_format($item['area'], 2) }} m&sup2;/pcs)
                                            </span>
                                        @endif

                                        <span class="rounded bg-stone-100 px-2 py-0.5 font-medium text-stone-700">
                                            Harga satuan: Rp {{ number_format($item['unit_price'], 0, ',', '.') }} / {{ $item['unit_label'] }}
                                        </span>

                                        @if ($item['design_file_name'])
                                            <span class="rounded border border-stone-400 bg-white px-2 py-0.5 font-semibold text-ink">
                                                File: {{ $item['design_file_name'] }}
                                            </span>
                                            @if ($item['design_page_count'])
                                                <span class="rounded bg-stone-100 px-2 py-0.5 font-medium text-stone-700">
                                                    PDF {{ $item['design_page_count'] }} halaman
                                                </span>
                                            @endif
                                        @elseif ($item['requires_design_file'])
                                            <span class="rounded border border-magenta bg-magenta-tint px-2 py-0.5 font-semibold text-magenta-deep">
                                                Upload nanti / via WhatsApp
                                            </span>
                                        @endif
                                    </div>

                                    @if (! empty($item['finishing_snapshot']))
                                        <p class="mt-2 text-xs text-stone-500">
                                            Finishing:
                                            {{ collect($item['finishing_snapshot'])->map(fn ($f) => "{$f['group']}: {$f['name']}")->join(' • ') }}
                                        </p>
                                    @endif
                                </div>
                            </div>

                            {{-- Item Update & Remove Forms (Siblings, never nested) --}}
                            <div class="mt-4 flex flex-col gap-3 border-t border-stone-100 pt-3.5 sm:flex-row sm:items-end sm:justify-between">
                                <form
                                    method="POST"
                                    action="{{ route('cart.update', $item['key']) }}"
                                    x-data="{ qty: {{ $item['qty'] }}, minOrder: {{ $item['min_order'] }} }"
                                    class="flex flex-1 flex-wrap items-end gap-2.5"
                                >
                                    @csrf
                                    @method('PATCH')

                                    <div>
                                        <label for="qty-{{ $item['key'] }}" class="block text-xs font-semibold text-stone-600">
                                            Jumlah ({{ $item['pricing_type'] === 'meteran' ? 'pcs' : $item['unit_label'] }})
                                        </label>
                                        <div class="mt-1 flex overflow-hidden rounded-lg border border-stone-300">
                                            <button
                                                type="button"
                                                @click="qty = Math.max(minOrder, Number(qty) - 1)"
                                                class="bg-magenta px-2.5 py-1.5 text-xs font-bold text-white cursor-pointer"
                                                aria-label="Kurangi jumlah"
                                            >
                                                &minus;
                                            </button>
                                            <input
                                                id="qty-{{ $item['key'] }}"
                                                type="number"
                                                name="qty"
                                                min="{{ $item['min_order'] }}"
                                                x-model.number="qty"
                                                class="w-16 border-x border-stone-200 py-1.5 text-center text-xs font-bold text-stone-900"
                                            >
                                            <button
                                                type="button"
                                                @click="qty = Math.max(minOrder, Number(qty) + 1)"
                                                class="bg-magenta px-2.5 py-1.5 text-xs font-bold text-white cursor-pointer"
                                                aria-label="Tambah jumlah"
                                            >
                                                +
                                            </button>
                                        </div>
                                    </div>

                                    <div class="min-w-[180px] flex-1">
                                        <label for="notes-{{ $item['key'] }}" class="block text-xs font-semibold text-stone-600">Catatan</label>
                                        <input
                                            id="notes-{{ $item['key'] }}"
                                            type="text"
                                            name="notes"
                                            value="{{ $item['notes'] }}"
                                            placeholder="Catatan cetak (opsional)"
                                            class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-1.5 text-xs text-stone-900 focus:border-ink"
                                        >
                                    </div>

                                    <button type="submit" class="rounded-lg bg-ink px-3.5 py-2 text-xs font-bold text-white hover:bg-ink-deep cursor-pointer">
                                        Simpan
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('cart.destroy', $item['key']) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-bold text-magenta-deep hover:bg-magenta-tint cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>

                {{-- Right Column: Order Summary --}}
                <aside class="lg:col-span-4">
                    <div class="sticky top-20 rounded-2xl border border-stone-200 bg-white p-5 shadow-xs">
                        <h2 class="text-base font-extrabold text-stone-900">Ringkasan Pesanan</h2>

                        <dl class="mt-4 space-y-2.5 text-sm">
                            <div class="flex items-center justify-between text-stone-600">
                                <dt>Jumlah Jenis Item</dt>
                                <dd class="font-semibold text-stone-900">{{ $cart['item_count'] }} item</dd>
                            </div>
                            <div class="flex items-center justify-between text-stone-600">
                                <dt>Total Kuantitas</dt>
                                <dd class="font-semibold text-stone-900">{{ number_format($cart['total_qty']) }}</dd>
                            </div>
                            <div class="flex items-center justify-between border-t border-stone-100 pt-3">
                                <dt class="font-bold text-stone-900">Subtotal Cetak</dt>
                                <dd class="text-xl font-extrabold text-ink">
                                    Rp {{ number_format($cart['subtotal'], 0, ',', '.') }}
                                </dd>
                            </div>
                        </dl>

                        @if ($cart['has_missing_files'])
                            <p class="mt-3 rounded-xl border border-stone-400 bg-paper p-3 text-sm text-ink">
                                Ada item tanpa file desain. Pesanan tetap dapat dibuat dengan status <strong>Menunggu File</strong>.
                            </p>
                        @endif

                        <div class="mt-5 space-y-2.5">
                            <a href="{{ route('checkout.create') }}" class="flex w-full items-center justify-center rounded-xl bg-magenta px-4 py-3 text-sm font-bold text-white shadow-xs transition hover:bg-magenta-deep">
                                Checkout Sekarang ({{ $cart['item_count'] }})
                            </a>
                            <a href="{{ route('catalog.index') }}" class="flex w-full items-center justify-center rounded-xl border border-magenta px-4 py-2.5 text-xs font-bold text-magenta transition hover:bg-magenta hover:text-white">
                                Pilih layanan lain
                            </a>
                        </div>
                    </div>
                </aside>
            </div>

            {{-- Mobile Sticky Cart Checkout Bar (Above h-16 bottom nav) --}}
            <div class="fixed inset-x-0 bottom-16 z-30 border-t border-stone-200 bg-white px-4 py-2.5 shadow-lg lg:hidden">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-xs text-stone-500">Total ({{ $cart['item_count'] }} item)</p>
                        <p class="whitespace-nowrap text-base font-extrabold text-ink">
                            Rp {{ number_format($cart['subtotal'], 0, ',', '.') }}
                        </p>
                    </div>
                    <a href="{{ route('checkout.create') }}" class="rounded-lg bg-magenta px-4 py-2.5 text-xs font-bold text-white shadow-xs">
                        Checkout ({{ $cart['item_count'] }})
                    </a>
                </div>
            </div>
        @endif
    </div>
@endsection
