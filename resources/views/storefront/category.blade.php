@extends('layouts.storefront')

@section('title', ($category ? $category->name : 'Semua produk') . ' - ' . ($siteSettings['site_name'] ?? 'Cipta Jaya Printing'))

@php
    $actionUrl = $category ? route('categories.show', $category) : route('catalog.index');
    $pageHeading = $activeSubcategory?->name ?? $category?->name ?? 'Semua produk';
@endphp

@section('content')
    <div class="mx-auto max-w-7xl px-4 pt-5">
        {{-- Breadcrumbs --}}
        <nav aria-label="Breadcrumb" class="mb-4 flex flex-wrap items-center gap-x-1.5 text-xs text-stone-500">
            <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center hover:text-ink hover:underline">Beranda</a>
            <span>/</span>
            <a href="{{ route('catalog.index') }}" class="inline-flex min-h-11 items-center {{ ! $category ? 'font-semibold text-stone-800' : 'hover:text-ink hover:underline' }}">Katalog</a>
            @if ($category)
                <span>/</span>
                <a href="{{ route('categories.show', $category) }}" class="inline-flex min-h-11 items-center {{ ! $activeSubcategory ? 'font-semibold text-stone-800' : 'hover:text-ink hover:underline' }}">
                    {{ $category->name }}
                </a>
            @endif
            @if ($activeSubcategory)
                <span>/</span>
                <span class="font-semibold text-stone-800">{{ $activeSubcategory->name }}</span>
            @endif
        </nav>

        {{-- Header Kategori --}}
        <div class="mb-5 flex flex-col justify-between gap-3 rounded-2xl border border-stone-200 bg-white p-5 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-xl font-extrabold text-stone-900 sm:text-2xl">{{ $pageHeading }}</h1>
                <p class="mt-1 text-sm text-stone-600">
                    {{ $category?->description ?? 'Semua layanan toko, dengan harga yang dihitung otomatis sesuai jumlah atau ukuran.' }}
                </p>
            </div>
            <span class="tabular w-fit text-sm font-semibold text-stone-700">
                {{ $products->total() }} produk
            </span>
        </div>

        <div class="grid gap-6 lg:grid-cols-12">
            {{-- Desktop Filter Sidebar --}}
            <aside class="hidden lg:col-span-3 lg:block">
                <form method="GET" action="{{ $actionUrl }}" class="space-y-5 rounded-2xl border border-stone-200 bg-white p-5">
                    @if ($filters['q'])
                        <input type="hidden" name="q" value="{{ $filters['q'] }}">
                    @endif
                    <input type="hidden" name="sort" value="{{ $filters['sort'] }}">

                    <div>
                        <h2 class="text-xs font-extrabold text-stone-900">Kategori</h2>
                        <ul class="mt-2.5 space-y-1 text-sm">
                            <li>
                                <a href="{{ route('catalog.index') }}" class="block rounded-lg px-2.5 py-1.5 {{ ! $category ? 'bg-magenta-tint font-bold text-magenta' : 'text-stone-700 hover:bg-stone-50' }}">
                                    Semua Kategori
                                </a>
                            </li>
                            @foreach ($categories as $cat)
                                <li>
                                    <a href="{{ route('categories.show', $cat) }}" class="block rounded-lg px-2.5 py-1.5 {{ $category?->id === $cat->id ? 'bg-magenta-tint font-bold text-magenta' : 'text-stone-700 hover:bg-stone-50' }}">
                                        {{ $cat->name }}
                                    </a>
                                    @if ($category?->id === $cat->id && $cat->subcategories->isNotEmpty())
                                        <ul class="mt-1 space-y-1 pl-3">
                                            @foreach ($cat->subcategories as $sub)
                                                <li>
                                                    <a href="{{ route('categories.show', ['category' => $cat, 'sub' => $sub->slug, 'sort' => $filters['sort']]) }}"
                                                       class="block rounded px-2 py-1 text-xs {{ $filters['sub'] === $sub->slug ? 'font-bold text-ink' : 'text-stone-600 hover:text-ink' }}">
                                                        &bull; {{ $sub->name }}
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="border-t border-stone-100 pt-4">
                        <h2 class="text-xs font-extrabold text-stone-900">Tipe Harga</h2>
                        <div class="mt-2.5 space-y-2 text-sm">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="type" value="" @checked($filters['type'] === '') class="text-ink focus:ring-ink">
                                <span>Semua Tipe</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="type" value="satuan" @checked($filters['type'] === 'satuan') class="text-ink focus:ring-ink">
                                <span>Satuan (Pcs / Lembar / Box)</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="type" value="meteran" @checked($filters['type'] === 'meteran') class="text-ink focus:ring-ink">
                                <span>Meteran (m&sup2;)</span>
                            </label>
                        </div>
                    </div>

                    <div class="border-t border-stone-100 pt-4">
                        <h2 class="text-xs font-extrabold text-stone-900">Rentang Harga Dasar</h2>
                        <div class="mt-2.5 grid grid-cols-2 gap-2">
                            <div>
                                <label for="desktop-min-price" class="text-xs text-stone-500">Min (Rp)</label>
                                <input id="desktop-min-price" type="number" min="0" name="min_price" value="{{ $filters['min_price'] }}" placeholder="0"
                                       class="mt-1 w-full rounded-lg border border-stone-300 px-2.5 py-1.5 text-xs focus:border-ink">
                            </div>
                            <div>
                                <label for="desktop-max-price" class="text-xs text-stone-500">Max (Rp)</label>
                                <input id="desktop-max-price" type="number" min="0" name="max_price" value="{{ $filters['max_price'] }}" placeholder="200000"
                                       class="mt-1 w-full rounded-lg border border-stone-300 px-2.5 py-1.5 text-xs focus:border-ink">
                            </div>
                        </div>
                    </div>

                    @if ($filters['sub'])
                        <input type="hidden" name="sub" value="{{ $filters['sub'] }}">
                    @endif

                    <div class="flex gap-2 pt-1">
                        <button type="submit" class="flex-1 rounded-lg bg-ink px-3 py-2 text-xs font-bold text-white hover:bg-ink-deep cursor-pointer">
                            Terapkan Filter
                        </button>
                        <a href="{{ $actionUrl }}" class="rounded-lg border border-stone-300 px-3 py-2 text-xs font-semibold text-stone-700 hover:bg-stone-50">
                            Reset
                        </a>
                    </div>
                </form>
            </aside>

            {{-- Main Catalog Grid + Sort Bar --}}
            <div class="lg:col-span-9">
                {{-- Mobile Filter & Sort Bar (Never Hidden!) --}}
                <div class="mb-4 flex items-center justify-between gap-2 rounded-xl border border-stone-200 bg-white p-2.5 lg:hidden">
                    <button
                        type="button"
                        onclick="document.getElementById('mobile-filter-dialog').showModal()"
                        class="inline-flex h-11 items-center gap-1.5 rounded-lg border border-stone-400 bg-stone-50 px-3 text-xs font-bold text-stone-800 cursor-pointer"
                    >
                        <svg class="h-4 w-4 text-ink" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                        Filter
                    </button>

                    <form method="GET" action="{{ $actionUrl }}" class="flex flex-1 items-center justify-end gap-2">
                        @foreach (['q', 'sub', 'type', 'min_price', 'max_price'] as $param)
                            @if ($filters[$param] !== '')
                                <input type="hidden" name="{{ $param }}" value="{{ $filters[$param] }}">
                            @endif
                        @endforeach
                        <label for="mobile-sort" class="text-xs font-medium text-stone-500">Urutkan:</label>
                        <select id="mobile-sort" name="sort" onchange="this.form.submit()" class="h-11 rounded-lg border border-stone-400 bg-white px-2.5 text-xs font-semibold text-stone-800">
                            <option value="terkait" @selected($filters['sort'] === 'terkait')>Paling Sesuai</option>
                            <option value="terlaris" @selected($filters['sort'] === 'terlaris')>Sering dipesan</option>
                            <option value="terbaru" @selected($filters['sort'] === 'terbaru')>Terbaru</option>
                            <option value="harga_asc" @selected($filters['sort'] === 'harga_asc')>Harga Terendah</option>
                            <option value="harga_desc" @selected($filters['sort'] === 'harga_desc')>Harga Tertinggi</option>
                        </select>
                    </form>
                </div>

                {{-- Desktop Sort Tabs --}}
                <div class="mb-4 hidden items-center justify-between rounded-xl border border-stone-200 bg-white px-4 py-2.5 lg:flex">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-semibold text-stone-500">Urutkan:</span>
                        @php
                            $sorts = [
                                'terkait' => 'Terkait',
                                'terlaris' => 'Sering dipesan',
                                'terbaru' => 'Terbaru',
                                'harga_asc' => 'Harga Termurah',
                                'harga_desc' => 'Harga Termahal',
                            ];
                        @endphp
                        @foreach ($sorts as $sortKey => $sortLabel)
                            @php
                                $sortUrl = request()->fullUrlWithQuery(['sort' => $sortKey]);
                            @endphp
                            <a href="{{ $sortUrl }}"
                               class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $filters['sort'] === $sortKey ? 'bg-magenta text-white' : 'bg-stone-100 text-stone-700 hover:bg-stone-200' }}">
                                {{ $sortLabel }}
                            </a>
                        @endforeach
                    </div>

                    @if ($filters['q'])
                        <p class="text-xs text-stone-600">
                            Hasil pencarian: <strong class="text-stone-900">"{{ $filters['q'] }}"</strong>
                        </p>
                    @endif
                </div>

                @if ($products->isEmpty())
                    @php
                        $hasFilter = collect(['q', 'sub', 'type', 'min_price', 'max_price'])->contains(fn ($key) => filled($filters[$key]));
                        $emptyBranch = $branches->firstWhere('is_main', true) ?? $branches->first();
                        $emptyWa = $emptyBranch ? 'https://wa.me/'.preg_replace('/\D+/', '', (string) $emptyBranch->whatsapp).'?text='.rawurlencode('Halo, saya mau tanya '.($category?->name ?? 'produk').'.') : null;
                    @endphp
                    <div class="rounded-xl border border-dashed border-stone-400 bg-white p-8 text-center sm:p-10">
                        @if ($hasFilter)
                            <p class="text-base font-bold text-ink">Tidak ada produk yang cocok dengan filter ini</p>
                            <p class="mt-1 text-sm text-stone-700">Hapus sebagian filter atau coba kata kunci lain.</p>
                            <a href="{{ $actionUrl }}" class="mt-5 inline-flex h-11 items-center rounded-lg bg-ink px-4 text-sm font-bold text-white hover:bg-ink-deep">
                                Hapus semua filter
                            </a>
                        @else
                            <p class="text-base font-bold text-ink">Daftar barang di kategori ini belum dimasukkan ke website</p>
                            <p class="mt-1 text-sm text-stone-700">Barangnya ada di toko. Tanyakan stok dan harga lewat WhatsApp dulu.</p>
                            @if ($emptyWa)
                                <a href="{{ $emptyWa }}" target="_blank" rel="noopener noreferrer" class="mt-5 inline-flex h-11 items-center rounded-lg bg-ink px-4 text-sm font-bold text-white hover:bg-ink-deep">
                                    Tanya lewat WhatsApp
                                </a>
                            @endif
                        @endif
                    </div>
                @else
                    <div class="grid grid-cols-2 gap-3.5 sm:grid-cols-3 lg:grid-cols-4 lg:gap-4">
                        @foreach ($products as $product)
                            <x-product-card :product="$product" />
                        @endforeach
                    </div>

                    <div class="mt-6">
                        {{ $products->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Native <dialog> Bottom Sheet: Mobile Filter --}}
    <dialog
        id="mobile-filter-dialog"
        closedby="any"
        aria-labelledby="mobile-filter-title"
        class="m-0 mt-auto max-h-[85vh] w-full max-w-none rounded-t-2xl bg-white p-0 text-stone-900 shadow-2xl"
    >
        <div class="p-5">
            <div class="flex items-center justify-between border-b border-stone-100 pb-3">
                <h2 id="mobile-filter-title" class="text-base font-bold text-stone-900">Filter produk</h2>
                <form method="dialog">
                    <button type="submit" class="rounded-lg bg-stone-100 px-3 py-1.5 text-xs font-semibold text-stone-700 cursor-pointer">
                        Tutup
                    </button>
                </form>
            </div>

            <form method="GET" action="{{ $actionUrl }}" class="mt-4 space-y-4">
                @if ($filters['q'])
                    <input type="hidden" name="q" value="{{ $filters['q'] }}">
                @endif
                <input type="hidden" name="sort" value="{{ $filters['sort'] }}">

                @if ($category && $category->subcategories->isNotEmpty())
                    <div>
                        <label for="mobile-sub-filter" class="text-xs font-bold text-stone-700">Subkategori</label>
                        <select id="mobile-sub-filter" name="sub" class="mt-1.5 w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                            <option value="">Semua Subkategori</option>
                            @foreach ($category->subcategories as $sub)
                                <option value="{{ $sub->slug }}" @selected($filters['sub'] === $sub->slug)>{{ $sub->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div>
                    <label for="mobile-type-filter" class="text-xs font-bold text-stone-700">Tipe Harga</label>
                    <select id="mobile-type-filter" name="type" class="mt-1.5 w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                        <option value="">Semua Tipe</option>
                        <option value="satuan" @selected($filters['type'] === 'satuan')>Satuan (Pcs / Lembar / Box)</option>
                        <option value="meteran" @selected($filters['type'] === 'meteran')>Meteran (m&sup2;)</option>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="mobile-min-price" class="text-xs font-bold text-stone-700">Harga Min (Rp)</label>
                        <input id="mobile-min-price" type="number" min="0" name="min_price" value="{{ $filters['min_price'] }}" placeholder="0"
                               class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="mobile-max-price" class="text-xs font-bold text-stone-700">Harga Max (Rp)</label>
                        <input id="mobile-max-price" type="number" min="0" name="max_price" value="{{ $filters['max_price'] }}" placeholder="200000"
                               class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                    </div>
                </div>

                <div class="flex gap-2 pt-2">
                    <button type="submit" class="flex-1 rounded-lg bg-ink px-4 py-2.5 text-sm font-bold text-white cursor-pointer">
                        Terapkan Filter
                    </button>
                    <a href="{{ $actionUrl }}" class="rounded-lg border border-stone-300 px-4 py-2.5 text-sm font-semibold text-stone-700">
                        Reset
                    </a>
                </div>
            </form>
        </div>
    </dialog>
@endsection
