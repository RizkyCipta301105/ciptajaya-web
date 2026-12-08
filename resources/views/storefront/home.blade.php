@extends('layouts.storefront')

@php
    $siteName = $siteSettings['site_name'] ?? 'Cipta Jaya Printing';
    $mainBranch = $branches->firstWhere('is_main', true) ?? $branches->first();
    $waNumber = $mainBranch ? preg_replace('/\D+/', '', (string) $mainBranch->whatsapp) : null;
    $waUrl = $waNumber ? 'https://wa.me/'.$waNumber.'?text='.rawurlencode('Halo '.$siteName.', saya mau print/fotokopi.') : null;
    $printCategory = $categories->firstWhere('slug', 'print-fotokopi');
    $priceBoard = $printCategory?->products ?? collect();
    $showcaseCategories = $categories->filter(fn ($category) => $category->products->isNotEmpty() && $category->id !== $printCategory?->id);
@endphp

@section('title', $siteName.' - Print, fotokopi, dan spanduk di Sukodono, Sidoarjo')

@section('content')
    {{-- Hero: satu pesan utama + papan harga print --}}
    <section class="mx-auto grid max-w-7xl gap-10 px-4 pb-12 pt-8 lg:grid-cols-[1.25fr_1fr] lg:items-center lg:pt-14">
        <div>
            <h1 class="max-w-2xl text-4xl font-black leading-[1.05] text-ink [font-stretch:118%] sm:text-5xl lg:text-6xl">
                Print, fotokopi, dan spanduk di Pekarungan, Sukodono.
            </h1>
            <p class="mt-5 max-w-xl text-base leading-relaxed text-stone-700 sm:text-lg">
                Kirim file lewat WhatsApp atau pesan di sini, lalu ambil di toko. Print dan fotokopi bisa ditunggu.
                Spanduk dikerjakan bersama mitra percetakan.
            </p>

            <div class="mt-7 flex flex-wrap gap-3">
                @if ($printCategory)
                    <a href="{{ route('categories.show', $printCategory) }}" class="inline-flex h-12 items-center rounded-lg bg-magenta px-5 text-sm font-bold text-white hover:bg-magenta-deep">
                        Pesan print sekarang
                    </a>
                @endif
                @if ($waUrl)
                    <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex h-12 items-center rounded-lg border border-ink px-5 text-sm font-bold text-ink hover:bg-ink hover:text-white">
                        Kirim file lewat WhatsApp
                    </a>
                @endif
            </div>
        </div>

        @if ($priceBoard->isNotEmpty())
            <aside aria-labelledby="papan-harga" class="crop-marks m-2 text-stone-500">
                <div class="rounded-sm bg-white p-6 text-ink ring-1 ring-stone-300 sm:p-8">
                    <div class="flex items-baseline justify-between gap-4 border-b-2 border-ink pb-3">
                        <h2 id="papan-harga" class="text-lg font-black">Harga print</h2>
                        <span class="text-xs text-stone-600">per lembar</span>
                    </div>
                    <ul class="divide-y divide-dashed divide-stone-300">
                        @foreach ($priceBoard as $item)
                            <li>
                                <a href="{{ route('products.show', $item) }}" class="flex items-baseline justify-between gap-4 py-3.5 hover:text-magenta">
                                    <span class="text-base font-semibold">{{ $item->name }}</span>
                                    <span class="tabular text-xl font-extrabold">Rp{{ number_format($item->startingPrice(), 0, ',', '.') }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    @if (! empty($siteSettings['operational_hours']))
                        <p class="mt-3 border-t-2 border-ink pt-3 text-sm text-stone-700">
                            Jam buka: {{ $siteSettings['operational_hours'] }}
                        </p>
                    @endif
                </div>
            </aside>
        @endif
    </section>

    {{-- Daftar layanan --}}
    <section aria-labelledby="layanan" class="border-y border-stone-300 bg-white">
        <div class="mx-auto max-w-7xl px-4 py-10">
            <h2 id="layanan" class="text-2xl font-black text-ink">Layanan toko</h2>
            <ul class="mt-6 grid gap-px overflow-hidden rounded-xl bg-stone-300 ring-1 ring-stone-300 sm:grid-cols-2 lg:grid-cols-5">
                @foreach ($categories as $category)
                    <li class="bg-white sm:last:odd:col-span-2 lg:last:odd:col-span-1">
                        <a href="{{ route('categories.show', $category) }}" class="flex h-full flex-col gap-3 p-5 hover:bg-paper">
                            <x-category-icon :icon="$category->icon" class="h-6 w-6 text-magenta" />
                            <span class="text-base font-bold text-ink">{{ $category->name }}</span>
                            @if ($category->description)
                                <span class="text-sm leading-relaxed text-stone-600">{{ $category->description }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- Info dari toko (banner yang diatur admin) --}}
    @if ($banners->isNotEmpty())
        <section
            data-carousel
            class="mx-auto mt-12 max-w-7xl px-4"
            aria-roledescription="carousel"
            aria-label="Info dari toko"
        >
            <div class="relative overflow-hidden rounded-xl border border-stone-300 bg-paper">
                <div class="carousel-track" tabindex="0" role="group" aria-label="Daftar info">
                    @foreach ($banners as $index => $banner)
                        <div
                            role="group"
                            aria-roledescription="slide"
                            aria-label="{{ $index + 1 }} dari {{ $banners->count() }}"
                            data-marker-name="Ke info {{ $index + 1 }}: {{ $banner->title }}"
                            class="relative grid min-h-[280px] md:grid-cols-2"
                        >
                            <div class="relative z-10 flex flex-col justify-center p-6 sm:p-10">
                                @if ($banner->badge_text)
                                    <p class="text-sm font-bold text-magenta">{{ $banner->badge_text }}</p>
                                @endif
                                <h2 class="mt-2 text-2xl font-black leading-tight text-ink sm:text-3xl">{{ $banner->title }}</h2>
                                @if ($banner->subtitle)
                                    <p class="mt-3 max-w-md text-sm leading-relaxed text-stone-700 sm:text-base">{{ $banner->subtitle }}</p>
                                @endif
                                @if ($banner->cta_url)
                                    <a href="{{ $banner->cta_url }}" class="mt-5 inline-flex h-11 w-fit items-center rounded-lg bg-ink px-4 text-sm font-bold text-white hover:bg-ink-deep">
                                        {{ $banner->cta_text ?: 'Lihat detail' }}
                                    </a>
                                @endif
                            </div>
                            <img
                                src="{{ $banner->image_path }}"
                                alt=""
                                width="1200"
                                height="480"
                                @if ($index === 0) fetchpriority="high" @else loading="lazy" @endif
                                class="hidden h-full w-full object-cover md:block"
                                onerror="this.parentElement.classList.remove('md:grid-cols-2'); this.remove()"
                            >
                        </div>
                    @endforeach
                </div>

                @if ($banners->count() > 1)
                    <div class="flex items-center justify-between border-t border-stone-300 bg-white px-2">
                        <button type="button" data-direction="previous" aria-label="Info sebelumnya" class="inline-flex h-11 w-11 items-center justify-center rounded-lg text-ink hover:bg-stone-100">
                            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M12.8 5.2a.75.75 0 010 1.06L9.06 10l3.74 3.74a.75.75 0 11-1.06 1.06l-4.27-4.27a.75.75 0 010-1.06l4.27-4.27a.75.75 0 011.06 0z" clip-rule="evenodd"/></svg>
                        </button>
                        <nav class="carousel-markers flex items-center justify-center" aria-label="Pilih info"></nav>
                        <button type="button" data-direction="next" aria-label="Info berikutnya" class="inline-flex h-11 w-11 items-center justify-center rounded-lg text-ink hover:bg-stone-100">
                            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.2 14.8a.75.75 0 010-1.06L10.94 10 7.2 6.26a.75.75 0 111.06-1.06l4.27 4.27a.75.75 0 010 1.06l-4.27 4.27a.75.75 0 01-1.06 0z" clip-rule="evenodd"/></svg>
                        </button>
                    </div>
                @endif
                <p class="sr-only" role="status" aria-live="polite"></p>
            </div>
        </section>
    @endif

    {{-- Promo kecil (posisi "promo" di admin banner) --}}
    @if ($promoBanners->isNotEmpty())
        <section aria-label="Promo toko" class="mx-auto mt-6 max-w-7xl px-4">
            <ul class="grid gap-3 sm:grid-cols-2">
                @foreach ($promoBanners->take(4) as $promo)
                    <li>
                        <a href="{{ $promo->cta_url ?: route('catalog.index') }}" class="flex h-full items-center gap-4 rounded-xl border border-stone-300 bg-white p-4 hover:border-ink">
                            <img src="{{ $promo->image_path }}" alt="" width="96" height="64" loading="lazy" class="h-16 w-24 shrink-0 rounded-sm bg-paper object-cover" onerror="this.remove()">
                            <span class="min-w-0">
                                @if ($promo->badge_text)
                                    <span class="block text-xs font-bold text-magenta">{{ $promo->badge_text }}</span>
                                @endif
                                <span class="block text-base font-bold text-ink">{{ $promo->title }}</span>
                                @if ($promo->subtitle)
                                    <span class="mt-0.5 block text-sm text-stone-700">{{ $promo->subtitle }}</span>
                                @endif
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Produk per kategori --}}
    @foreach ($showcaseCategories as $category)
        <section aria-labelledby="kategori-{{ $category->slug }}" class="mx-auto mt-14 max-w-7xl px-4">
            <div class="flex flex-wrap items-end justify-between gap-3 border-b-2 border-ink pb-3">
                <div class="max-w-2xl">
                    <h2 id="kategori-{{ $category->slug }}" class="text-2xl font-black text-ink">{{ $category->name }}</h2>
                    @if ($category->description)
                        <p class="mt-1 text-sm text-stone-700">{{ $category->description }}</p>
                    @endif
                </div>
                <a href="{{ route('categories.show', $category) }}" class="inline-flex min-h-11 items-center text-sm font-bold text-ink underline underline-offset-4 hover:text-magenta">
                    Semua {{ \Illuminate\Support\Str::lower($category->name) }}
                </a>
            </div>

            <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($category->products->take(4) as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
        </section>
    @endforeach

    {{-- Datang ke toko --}}
    @if ($mainBranch)
        <section aria-labelledby="datang" class="mx-auto mt-16 max-w-7xl px-4">
            <div class="grid gap-8 rounded-xl bg-white p-6 ring-1 ring-stone-300 sm:p-10 lg:grid-cols-2">
                <div>
                    <h2 id="datang" class="text-2xl font-black text-ink">Cara pesan</h2>
                    <ol class="mt-5 space-y-4 text-sm leading-relaxed text-stone-800">
                        <li class="flex gap-3">
                            <span class="tabular font-black text-magenta">01</span>
                            <span>Pilih layanan, isi jumlah atau ukuran, dan lihat total harganya langsung.</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="tabular font-black text-magenta">02</span>
                            <span>Pilih bayar tunai saat ambil, atau bayar online lewat QRIS, virtual account, atau e-wallet. Spanduk, stiker, kartu nama, ID card, dan brosur perlu DP 50% dulu.</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="tabular font-black text-magenta">03</span>
                            <span>Unggah file di halaman pesanan atau kirim lewat WhatsApp, lalu ambil di toko. Toko tidak melayani antar.</span>
                        </li>
                    </ol>
                </div>

                <div class="border-t border-stone-300 pt-6 lg:border-l lg:border-t-0 lg:pl-8 lg:pt-0">
                    <figure class="crop-marks mb-5">
                        <img
                            src="{{ asset('images/toko/depan-toko.jpg') }}"
                            alt="Depan toko Cipta Jaya Printing di Pekarungan, Sukodono, dengan papan nama toko di atas pintu"
                            width="1156"
                            height="465"
                            loading="lazy"
                            class="aspect-[1156/465] w-full rounded-lg object-cover"
                        >
                        <figcaption class="mt-2 text-xs text-stone-600">Tampak depan toko.</figcaption>
                    </figure>
                    <h3 class="text-lg font-bold text-ink">{{ $mainBranch->name }}</h3>
                    <p class="mt-2 text-sm text-stone-700">{{ $mainBranch->address }}</p>
                    <p class="mt-1 text-sm text-stone-700">{{ $mainBranch->operational_hours }}</p>
                    <div class="mt-5 flex flex-wrap gap-2">
                        @if ($mainBranch->google_maps_url)
                            <a href="{{ $mainBranch->google_maps_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex h-11 items-center rounded-lg bg-ink px-4 text-sm font-bold text-white hover:bg-ink-deep">
                                Buka di Google Maps
                            </a>
                        @endif
                        @if ($waUrl)
                            <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex h-11 items-center rounded-lg border border-ink px-4 text-sm font-bold text-ink hover:bg-ink hover:text-white">
                                WhatsApp {{ $mainBranch->phone }}
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    @endif
@endsection
