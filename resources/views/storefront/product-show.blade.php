@extends('layouts.storefront')

@section('title', $product->name . ' - ' . ($siteSettings['site_name'] ?? 'Cipta Jaya Printing'))

@section('content')
    <div class="mx-auto max-w-7xl px-4 pb-24 pt-5 lg:pb-8">
        {{-- Breadcrumbs --}}
        <nav aria-label="Breadcrumb" class="mb-5 flex flex-wrap items-center gap-x-1.5 text-xs text-stone-500">
            <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center hover:text-ink hover:underline">Beranda</a>
            <span>/</span>
            @if ($product->category)
                <a href="{{ route('categories.show', $product->category) }}" class="inline-flex min-h-11 items-center hover:text-ink hover:underline">
                    {{ $product->category->name }}
                </a>
                <span>/</span>
            @endif
            @if ($product->subcategory)
                <a href="{{ route('categories.show', ['category' => $product->category, 'sub' => $product->subcategory->slug]) }}" class="inline-flex min-h-11 items-center hover:text-ink hover:underline">
                    {{ $product->subcategory->name }}
                </a>
                <span>/</span>
            @endif
            <span class="font-semibold text-stone-800">{{ $product->name }}</span>
        </nav>

        <div x-data="printCalculator(@js($calculatorConfig), @js(old('upload_mode', 'later')))" class="grid gap-8 lg:grid-cols-12">
            {{-- Left Column: Product Preview + Description & File Guidelines --}}
            <div class="space-y-6 lg:col-span-5">
                @php $mainImage = $product->thumbnail ?: '/images/products/product-card.svg'; @endphp
                <div
                    class="overflow-hidden rounded-2xl border border-stone-200 bg-white p-4"
                    x-data="{ activeImage: @js($mainImage), failed: false, fallback: '/images/products/product-card.svg' }"
                >
                    <div class="aspect-square overflow-hidden rounded-xl bg-stone-100">
                        {{-- src ditulis di HTML supaya foto utama dimuat tanpa menunggu Alpine. --}}
                        <img
                            src="{{ $mainImage }}"
                            :src="failed ? fallback : activeImage"
                            alt="{{ $product->name }}"
                            width="800"
                            height="800"
                            fetchpriority="high"
                            x-init="if ($el.complete && $el.naturalWidth === 0) failed = true"
                            x-on:error="failed = true"
                            class="h-full w-full object-cover"
                        >
                    </div>
                    @if (str_starts_with($mainImage, 'https://images.unsplash.com/'))
                        <p x-show="! failed && activeImage.startsWith('https://images.unsplash.com/')" class="mt-2 text-xs text-stone-600">
                            Foto ilustrasi dari Unsplash, bukan hasil cetak toko.
                        </p>
                    @endif

                    @if (count((array) $product->gallery) > 1)
                        <div class="mt-3 flex gap-2 overflow-x-auto pb-1">
                            @foreach ((array) $product->gallery as $galleryImage)
                                <button
                                    type="button"
                                    @click="activeImage = @js($galleryImage); failed = false"
                                    :class="activeImage === @js($galleryImage) ? 'border-magenta ring-2 ring-magenta/20' : 'border-stone-200'"
                                    class="h-14 w-14 shrink-0 overflow-hidden rounded-lg border bg-stone-50 cursor-pointer"
                                >
                                    <img src="{{ $galleryImage }}" alt="{{ $product->name }}" class="h-full w-full object-cover">
                                </button>
                            @endforeach
                        </div>
                    @endif

                    <div class="mt-4 grid grid-cols-3 gap-2 border-t border-stone-100 pt-3 text-center text-xs">
                        <div class="rounded-lg bg-stone-50 p-2">
                            <p class="text-xs text-stone-500">Tipe Hitung</p>
                            <p class="mt-0.5 font-bold text-stone-900">{{ $product->isMeteran() ? 'Meteran (m²)' : 'Satuan' }}</p>
                        </div>
                        <div class="rounded-lg bg-stone-50 p-2">
                            <p class="text-xs text-stone-500">Min. Order</p>
                            <p class="mt-0.5 font-bold text-stone-900">{{ $product->min_order }} {{ $product->isMeteran() ? 'pcs' : $product->unit_label }}</p>
                        </div>
                        <div class="rounded-lg bg-stone-50 p-2">
                            <p class="text-xs text-stone-500">Pengerjaan</p>
                            <p class="mt-0.5 font-bold text-ink">{{ $product->leadTimeLabel() }}</p>
                        </div>
                    </div>
                </div>

                {{-- Tabs Deskripsi & Panduan File --}}
                <div class="rounded-2xl border border-stone-200 bg-white">
                    <div class="flex border-b border-stone-200 px-4">
                        <button
                            type="button"
                            @click="activeTab = 'description'"
                            :class="activeTab === 'description' ? 'border-b-2 border-magenta text-magenta' : 'text-stone-600 hover:text-stone-900'"
                            class="px-4 py-3 text-sm font-bold cursor-pointer"
                        >
                            Deskripsi Produk
                        </button>
                        @if ($product->requires_design_file)
                        <button
                            type="button"
                            @click="activeTab = 'guidelines'"
                            :class="activeTab === 'guidelines' ? 'border-b-2 border-magenta text-magenta' : 'text-stone-600 hover:text-stone-900'"
                            class="px-4 py-3 text-sm font-bold cursor-pointer"
                        >
                            Panduan File Desain
                        </button>
                        @endif
                    </div>

                    <div class="p-5 text-sm leading-relaxed text-stone-700">
                        <div x-show="activeTab === 'description'" class="space-y-2">
                            <p>{{ $product->description }}</p>
                            <p class="text-xs text-stone-500">SKU: {{ $product->sku }}</p>
                        </div>

                        <div x-show="activeTab === 'guidelines'" style="display: none;" class="space-y-2">
                            <p class="font-semibold text-stone-900">Ketentuan Siap Cetak:</p>
                            <p>{{ $product->file_guidelines ?: 'Siapkan file PDF, AI, CDR, atau JPG resolusi tinggi mode warna CMYK.' }}</p>
                            <p class="rounded-lg bg-paper p-3 text-xs text-ink">
                                Anda dapat langsung mengunggah file (PDF, JPG, PNG, ZIP, RAR maks. 50 MB) atau memilih upload nanti / kirim via WhatsApp.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Interactive Live Print Calculator + Add to Cart Form --}}
            <div class="lg:col-span-7">
                <form
                    id="add-to-cart-form"
                    method="POST"
                    action="{{ route('cart.store') }}"
                    enctype="multipart/form-data"
                    class="rounded-2xl border border-stone-200 bg-white p-5 sm:p-6"
                >
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <input type="hidden" name="product_variant_id" :value="selectedVariantId">

                    <template x-for="group in config.finishingGroups" :key="group.group_name">
                        <input type="hidden" name="finishing_options[]" :value="selectedFinishings[group.group_name]">
                    </template>

                    @if ($errors->any())
                        <div role="alert" class="mb-5 rounded-xl border border-magenta bg-magenta-tint p-3.5 text-sm text-magenta-deep">
                            <p class="font-bold">Periksa kembali isian formulir Anda:</p>
                            <ul class="mt-1 list-disc pl-4">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="border-b border-stone-100 pb-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-semibold text-stone-600">
                                {{ $product->isMeteran() ? 'Kalkulator Meteran' : 'Kalkulator Satuan' }}
                            </span>
                            @if ($product->sold_count > 0)
                                <span class="text-xs text-stone-600">&middot; dipesan {{ number_format($product->sold_count, 0, ',', '.') }} kali</span>
                            @endif
                        </div>
                        <h1 class="mt-1 text-2xl font-black leading-tight text-ink sm:text-3xl">{{ $product->name }}</h1>
                        @if ($product->short_description)
                            <p class="mt-1 text-sm text-stone-600">{{ $product->short_description }}</p>
                        @endif

                        <div class="mt-3 flex flex-wrap items-baseline gap-2">
                            <span class="tabular text-3xl font-black text-ink" x-text="formatRp(activeUnitPrice)"></span>
                            <span class="text-sm font-medium text-stone-500">/ {{ $product->unit_label }}</span>
                            <span x-show="wholesaleSavings > 0" style="display: none;" class="rounded-full border border-ink bg-white px-2.5 py-0.5 text-xs font-bold text-ink">
                                Harga Grosir Aktif
                            </span>
                        </div>
                    </div>

                    <div class="mt-5 space-y-6">
                        {{-- 1. Varian / Bahan --}}
                        @php
                            $step = 0;
                            $countsPdfPages = (bool) $calculatorConfig['countsPdfPages'];
                        @endphp
                        @if ($product->variants->isNotEmpty())
                            <div>
                                <h2 class="text-sm font-bold text-stone-900">{{ ++$step }}. Pilih bahan atau varian</h2>
                                <div class="mt-2.5 grid gap-2 sm:grid-cols-2">
                                    <template x-for="variant in config.variants" :key="variant.id">
                                        <button
                                            type="button"
                                            @click="selectedVariantId = variant.id"
                                            :aria-pressed="(selectedVariantId === variant.id).toString()"
                                            :class="selectedVariantId === variant.id
                                                ? 'border-ink bg-paper text-ink ring-1 ring-ink'
                                                : 'border-stone-400 bg-white text-stone-700 hover:border-ink'"
                                            class="flex min-h-11 items-center justify-between rounded-xl border px-3.5 py-2.5 text-left text-xs font-semibold transition cursor-pointer"
                                        >
                                            <span x-text="variant.name"></span>
                                            <span
                                                class="ml-2 shrink-0 text-xs"
                                                :class="variant.price_delta === 0 ? 'text-stone-500' : (variant.price_delta > 0 ? 'text-ink' : 'text-magenta-deep')"
                                                x-text="variant.price_delta === 0 ? 'Standar' : (variant.price_delta > 0 ? '+ ' + formatRp(variant.price_delta) : '- ' + formatRp(Math.abs(variant.price_delta)))"
                                            ></span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        @endif

                        {{-- 2. Tabel Harga Grosir (Live Highlighted) --}}
                        @if ($product->priceTiers->count() > 1)
                            <div>
                                <div class="flex items-center justify-between">
                                    <h2 class="text-sm font-bold text-stone-900">{{ ++$step }}. Harga turun kalau pesan banyak</h2>
                                    <span class="text-xs text-stone-500">
                                        Otomatis mengikuti total {{ $product->isMeteran() ? 'luas (m²)' : 'jumlah' }}
                                    </span>
                                </div>
                                <div class="mt-2.5 grid grid-cols-3 gap-2">
                                    <template x-for="tier in sortedTiers" :key="tier.id">
                                        <div
                                            :class="activeTier.id === tier.id
                                                ? 'border-magenta bg-magenta-tint ring-1 ring-magenta'
                                                : 'border-stone-200 bg-stone-50'"
                                            class="rounded-xl border p-2.5 text-center transition"
                                        >
                                            <p class="text-xs font-semibold text-stone-600"
                                               x-text="tier.max_qty ? (tier.min_qty + ' - ' + tier.max_qty + ' ' + config.unitLabel) : ('≥ ' + tier.min_qty + ' ' + config.unitLabel)"></p>
                                            <p class="mt-1 text-sm font-extrabold"
                                               :class="activeTier.id === tier.id ? 'text-magenta' : 'text-stone-900'"
                                               x-text="formatRp(tierUnitPrice(tier))"></p>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        @endif

                        {{-- Print dokumen per lembar: file dulu, supaya halaman PDF bisa mengisi jumlah lembar. --}}
                        @if ($countsPdfPages)
                            @include('storefront.partials.product-file-fieldset', ['stepNumber' => ++$step])
                        @endif

                        {{-- 3. Dimensi (Khusus Meteran) & Jumlah --}}
                        <div>
                            <h2 class="text-sm font-bold text-stone-900">
                                {{ ++$step }}. {{ $product->isMeteran() ? 'Ukuran Cetak & Jumlah' : ($countsPdfPages ? 'Jumlah lembar' : 'Jumlah Pesanan') }}
                            </h2>

                            <div class="mt-2.5 grid gap-3 sm:grid-cols-3">
                                @if ($countsPdfPages)
                                    <div x-show="hasPdfCount" style="display: none;">
                                        <label for="calc-copies" class="text-xs font-semibold text-stone-700">Rangkap (salinan)</label>
                                        <div class="mt-1 flex overflow-hidden rounded-lg border border-stone-400">
                                            <button
                                                type="button"
                                                @click="decrementCopies()"
                                                class="h-11 w-11 shrink-0 bg-ink text-base font-bold text-white hover:bg-ink-deep"
                                                aria-label="Kurangi rangkap"
                                            >
                                                &minus;
                                            </button>
                                            <input
                                                id="calc-copies"
                                                type="number"
                                                min="1"
                                                max="1000"
                                                x-model.number="copies"
                                                @change="normalizeCopies()"
                                                class="w-full border-x border-stone-200 px-2 py-2 text-center text-sm font-bold text-stone-900"
                                            >
                                            <button
                                                type="button"
                                                @click="incrementCopies()"
                                                class="h-11 w-11 shrink-0 bg-ink text-base font-bold text-white hover:bg-ink-deep"
                                                aria-label="Tambah rangkap"
                                            >
                                                +
                                            </button>
                                        </div>
                                    </div>
                                @endif
                                @if ($product->isMeteran())
                                    <div>
                                        <label for="calc-length" class="text-xs font-semibold text-stone-700">Panjang (meter)</label>
                                        <input
                                            id="calc-length"
                                            name="length"
                                            type="number"
                                            step="0.1"
                                            :min="config.minLength"
                                            x-model.number="length"
                                            required
                                            class="mt-1 h-11 w-full rounded-lg border border-stone-400 px-3 text-sm font-semibold text-stone-900 focus:border-ink"
                                        >
                                    </div>
                                    <div>
                                        <label for="calc-width" class="text-xs font-semibold text-stone-700">Lebar (meter)</label>
                                        <input
                                            id="calc-width"
                                            name="width"
                                            type="number"
                                            step="0.1"
                                            :min="config.minWidth"
                                            x-model.number="width"
                                            required
                                            class="mt-1 h-11 w-full rounded-lg border border-stone-400 px-3 text-sm font-semibold text-stone-900 focus:border-ink"
                                        >
                                    </div>
                                @endif

                                <div>
                                    <label for="calc-qty" class="text-xs font-semibold text-stone-700">
                                        Jumlah ({{ $product->isMeteran() ? 'pcs' : $product->unit_label }})
                                    </label>
                                    <div class="mt-1 flex overflow-hidden rounded-lg border border-stone-300">
                                        <button
                                            type="button"
                                            @click="decrementQty()"
                                            class="h-11 w-11 shrink-0 bg-ink text-base font-bold text-white hover:bg-ink-deep"
                                            aria-label="Kurangi jumlah"
                                        >
                                            &minus;
                                        </button>
                                        <input
                                            id="calc-qty"
                                            name="qty"
                                            type="number"
                                            :min="config.minOrder"
                                            x-model.number="qty"
                                            @change="normalizeQty()"
                                            required
                                            class="w-full border-x border-stone-200 px-2 py-2 text-center text-sm font-bold text-stone-900"
                                        >
                                        <button
                                            type="button"
                                            @click="incrementQty()"
                                            class="h-11 w-11 shrink-0 bg-ink text-base font-bold text-white hover:bg-ink-deep"
                                            aria-label="Tambah jumlah"
                                        >
                                            +
                                        </button>
                                    </div>
                                </div>
                            </div>

                            @if ($countsPdfPages)
                                <p x-show="hasPdfCount && qtyMatchesPdf" style="display: none;" class="mt-2 text-xs text-stone-600">
                                    <span class="tabular" x-text="pdfPages"></span> halaman &times;
                                    <span class="tabular" x-text="copies"></span> rangkap =
                                    <strong class="tabular text-stone-900" x-text="pdfSheets"></strong> lembar.
                                </p>
                                <p x-show="hasPdfCount && ! qtyMatchesPdf" style="display: none;" class="mt-2 text-xs font-semibold text-magenta-deep">
                                    Jumlah lembar berbeda dari <span class="tabular" x-text="pdfPages"></span> halaman &times; <span class="tabular" x-text="copies"></span> rangkap.
                                    Kalau hanya sebagian halaman yang dicetak, tulis halamannya di catatan.
                                </p>
                                <p x-show="! hasPdfCount" class="mt-2 text-xs text-stone-600">
                                    Pilih file PDF di langkah sebelumnya supaya jumlah lembar terisi otomatis.
                                </p>
                            @endif

                            @if ($product->isMeteran())
                                <p class="mt-2 text-xs text-stone-600">
                                    Luas terhitung:
                                    <strong class="text-stone-900" x-text="effectiveAreaPerUnit + ' m²/pcs'"></strong>
                                    (Total luas: <strong class="text-ink" x-text="totalArea + ' m²'"></strong>
                                    @if ($product->min_area)
                                        &bull; Min. tagihan {{ number_format($product->min_area, 1) }} m&sup2;/pcs
                                    @endif)
                                </p>
                            @endif
                        </div>

                        {{-- 4. Opsi Finishing --}}
                        @if ($product->finishingOptions->isNotEmpty())
                            <div class="space-y-4">
                                <h2 class="text-sm font-bold text-stone-900">{{ ++$step }}. Pilihan finishing</h2>
                                <template x-for="group in config.finishingGroups" :key="group.group_name">
                                    <div>
                                        <p class="text-xs font-semibold text-stone-600" x-text="group.group_name"></p>
                                        <div class="mt-1.5 grid gap-2 sm:grid-cols-2">
                                            <template x-for="option in group.options" :key="option.id">
                                                <button
                                                    type="button"
                                                    @click="selectedFinishings[group.group_name] = option.id"
                                                    :aria-pressed="(selectedFinishings[group.group_name] === option.id).toString()"
                                                    :class="selectedFinishings[group.group_name] === option.id
                                                        ? 'border-ink bg-paper text-ink ring-1 ring-ink'
                                                        : 'border-stone-400 bg-white text-stone-700 hover:border-ink'"
                                                    class="flex min-h-11 items-center justify-between rounded-xl border px-3 py-2 text-left text-xs font-semibold transition cursor-pointer"
                                                >
                                                    <span x-text="option.name"></span>
                                                    <span class="ml-2 shrink-0 text-xs"
                                                          x-text="option.price === 0 ? 'Gratis' : ('+ ' + formatRp(option.price) + (option.price_type === 'flat' ? ' (flat)' : (option.price_type === 'per_area' ? '/m²' : '/unit')))"></span>
                                                </button>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        @endif

                        {{-- 5. File Desain Siap Cetak & Catatan (barang ATK tidak butuh file) --}}
                        @if ($countsPdfPages)
                            {{-- Sudah tampil sebelum langkah jumlah. --}}
                        @elseif ($product->requires_design_file)
                            @include('storefront.partials.product-file-fieldset', ['stepNumber' => ++$step])
                        @else
                            <input type="hidden" name="upload_mode" value="later">
                            <div class="rounded-xl border border-stone-200 bg-stone-50/70 p-4">
                                <label for="item-notes" class="block text-sm font-bold text-stone-900">{{ ++$step }}. Catatan (opsional)</label>
                                <textarea
                                    id="item-notes"
                                    name="notes"
                                    rows="2"
                                    placeholder="Contoh: warna tinta biru"
                                    class="mt-1 w-full rounded-lg border border-stone-400 bg-white px-3 py-2 text-sm text-stone-900 focus:border-ink"
                                >{{ old('notes') }}</textarea>
                            </div>
                        @endif

                        {{-- 6. Ringkasan Estimasi Harga & CTA --}}
                        <div class="rounded-2xl border border-stone-200 bg-stone-50 p-4 sm:p-5">
                            <h2 class="text-xs font-extrabold text-stone-500">Ringkasan Estimasi Biaya</h2>

                            <dl class="mt-3 space-y-2 text-sm">
                                <div class="flex items-center justify-between text-stone-700">
                                    <dt>
                                        Biaya Cetak
                                        <span class="text-xs text-stone-500"
                                              x-text="isMeteran ? ('(' + totalArea + ' m² × ' + formatRp(activeUnitPrice) + ')') : ('(' + qty + ' × ' + formatRp(activeUnitPrice) + ')')"></span>
                                    </dt>
                                    <dd class="font-semibold text-stone-900" x-text="formatRp(printSubtotal)"></dd>
                                </div>

                                <div class="flex items-center justify-between text-stone-700">
                                    <dt>Total Finishing</dt>
                                    <dd class="font-semibold text-stone-900" x-text="formatRp(finishingTotal)"></dd>
                                </div>

                                <div x-show="wholesaleSavings > 0" style="display: none;" class="flex items-center justify-between text-magenta-deep">
                                    <dt>Hemat Diskon Grosir</dt>
                                    <dd class="font-bold" x-text="'- ' + formatRp(wholesaleSavings)"></dd>
                                </div>

                                <div class="flex items-center justify-between gap-3 border-t border-stone-200 pt-3">
                                    <dt class="text-sm font-extrabold text-stone-900 sm:text-base">Total Estimasi Harga</dt>
                                    <dd class="shrink-0 whitespace-nowrap text-xl font-extrabold text-ink sm:text-2xl" x-text="formatRp(grandTotal)"></dd>
                                </div>
                            </dl>

                            <div class="mt-4 flex flex-col gap-2.5 sm:flex-row">
                                <button
                                    type="submit"
                                    class="flex-1 rounded-xl bg-magenta px-4 py-3 text-sm font-bold text-white transition hover:bg-magenta-deep cursor-pointer"
                                >
                                    Masukkan ke keranjang
                                </button>
                                @if ($branches->isNotEmpty())
                                    @php $mainBranch = $branches->firstWhere('is_main', true) ?? $branches->first(); @endphp
                                    <a
                                        :href="'https://wa.me/{{ preg_replace('/\D+/', '', $mainBranch->whatsapp) }}?text=' + encodeURIComponent('Halo ' + @js($siteSettings['site_name'] ?? 'Cipta Jaya Printing') + ', saya mau tanya ' + @js($product->name) + '. Perkiraan total: ' + formatRp(grandTotal))"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center justify-center rounded-xl border border-ink px-5 py-3 text-sm font-bold text-ink hover:bg-ink hover:text-white"
                                    >
                                        Tanya lewat WhatsApp
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            {{-- Mobile Sticky Calculator Summary Bar (Positioned cleanly ABOVE h-16 bottom nav) --}}
            <div class="fixed inset-x-0 bottom-16 z-30 border-t border-stone-200 bg-white px-4 py-2.5 shadow-lg lg:hidden">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-xs text-stone-500">Estimasi Total</p>
                        <p class="whitespace-nowrap text-base font-extrabold text-ink" x-text="formatRp(grandTotal)"></p>
                    </div>
                    <button
                        type="submit"
                        form="add-to-cart-form"
                        class="inline-flex h-11 items-center rounded-lg bg-magenta px-4 text-xs font-bold text-white hover:bg-magenta-deep cursor-pointer"
                    >
                        Masukkan ke keranjang
                    </button>
                </div>
            </div>
        </div>

        {{-- Produk Terkait --}}
        @if ($relatedProducts->isNotEmpty())
            <section class="mt-12">
                <h2 class="mb-4 text-lg font-extrabold text-stone-900">Produk lain di kategori ini</h2>
                <div class="grid grid-cols-2 gap-3.5 sm:grid-cols-4">
                    @foreach ($relatedProducts as $related)
                        <x-product-card :product="$related" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
