@extends('layouts.admin')

@section('title', 'Kelola Produk')
@section('header', 'Daftar Produk Cetak')

@php
    $isFiltered = $search !== '' || $categoryId !== null;
@endphp

@section('content')
    <div class="mb-4 flex flex-col justify-between gap-3 rounded-lg border border-stone-300 bg-white p-4 sm:flex-row sm:items-center">
        <form
            method="GET"
            action="{{ route('admin.products.index') }}"
            x-data="{ loading: false }"
            x-on:submit="loading = true"
            x-on:pageshow.window="loading = false"
            class="flex flex-wrap items-center gap-2"
        >
            <label for="product-search" class="sr-only">Cari produk</label>
            <input
                id="product-search"
                type="search"
                name="q"
                value="{{ $search }}"
                placeholder="Cari nama atau SKU..."
                class="h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-xs focus:border-ink sm:w-52"
            >
            <label for="product-category-filter" class="sr-only">Filter kategori</label>
            <select id="product-category-filter" name="category_id" class="h-11 rounded-lg border border-stone-400 bg-white px-3 text-xs focus:border-ink">
                <option value="">Semua kategori</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" @selected($categoryId === $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
            <button type="submit" x-bind:disabled="loading" x-bind:aria-busy="loading" class="inline-flex h-11 items-center rounded-lg bg-ink px-4 text-xs font-bold text-white hover:bg-ink-deep disabled:opacity-70 cursor-pointer">
                <span x-show="! loading">Filter</span>
                <span x-show="loading" x-cloak>Memuat...</span>
            </button>
            @if ($isFiltered)
                <a href="{{ route('admin.products.index') }}" class="inline-flex h-11 items-center px-2 text-xs font-bold text-magenta underline underline-offset-4 hover:text-magenta-deep">
                    Reset
                </a>
            @endif
        </form>

        <a href="{{ route('admin.products.create') }}" class="inline-flex h-11 w-fit shrink-0 items-center rounded-lg bg-magenta px-4 text-sm font-bold text-white hover:bg-magenta-deep">
            Tambah produk
        </a>
    </div>

    <div class="admin-table-wrapper rounded-lg border border-stone-300 bg-white">
        <table class="admin-responsive-table w-full border-collapse text-left text-sm">
            <thead class="border-b-2 border-ink bg-paper text-xs font-bold text-stone-700">
                <tr>
                    <th scope="col" class="px-4 py-3">Produk</th>
                    <th scope="col" class="px-4 py-3">Kategori</th>
                    <th scope="col" class="px-4 py-3">Tipe</th>
                    <th scope="col" class="px-4 py-3">Harga dasar</th>
                    <th scope="col" class="px-4 py-3">Status</th>
                    <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-200">
                @forelse ($products as $product)
                    <tr class="hover:bg-paper/60">
                        <td data-label="Produk" class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <img
                                    src="{{ $product->thumbnail ?: '/images/products/product-card.svg' }}"
                                    alt="{{ $product->name }}"
                                    width="44"
                                    height="44"
                                    loading="lazy"
                                    class="h-11 w-11 shrink-0 rounded-md border border-stone-300 object-cover"
                                >
                                <div class="min-w-0">
                                    <p class="font-bold text-ink">{{ $product->name }}</p>
                                    <p class="text-xs text-stone-600">
                                        SKU: {{ $product->sku }}, {{ $product->variants_count }} varian, {{ $product->price_tiers_count }} jenjang
                                    </p>
                                </div>
                            </div>
                        </td>
                        <td data-label="Kategori" class="px-4 py-3 text-xs text-stone-700">
                            <p class="font-semibold text-ink">{{ $product->category?->name }}</p>
                            @if ($product->subcategory)
                                <p class="text-stone-600">{{ $product->subcategory->name }}</p>
                            @endif
                        </td>
                        <td data-label="Tipe" class="px-4 py-3 text-xs">
                            <span class="inline-flex rounded-md border border-stone-300 bg-paper px-2 py-0.5 font-semibold text-stone-800">
                                {{ $product->isMeteran() ? 'Meteran' : 'Satuan' }} ({{ $product->unit_label }})
                            </span>
                        </td>
                        <td data-label="Harga dasar" class="tabular whitespace-nowrap px-4 py-3 font-bold text-ink">
                            Rp {{ number_format($product->base_price, 0, ',', '.') }}
                        </td>
                        <td data-label="Status" class="px-4 py-3 text-xs">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 font-bold {{ $product->is_active ? 'bg-ink text-white' : 'bg-stone-200 text-stone-700' }}">
                                {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td data-actions class="px-4 py-3 text-right">
                            <div class="inline-flex items-center gap-2">
                                <a href="{{ route('admin.products.edit', $product) }}" class="inline-flex h-11 items-center rounded-lg border border-ink px-3 text-xs font-bold text-ink hover:bg-ink hover:text-white">Ubah</a>
                                <form
                                    method="POST"
                                    action="{{ route('admin.products.destroy', $product) }}"
                                    data-confirm="Hapus produk {{ $product->name }}? Foto dan aturan harga produk ini ikut dihapus."
                                    data-confirm-title="Hapus produk"
                                    data-confirm-button="Hapus produk"
                                    data-confirm-tone="danger"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex h-11 items-center rounded-lg border border-magenta px-3 text-xs font-bold text-magenta-deep hover:bg-magenta-tint cursor-pointer">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td data-empty colspan="6" class="px-4 py-10 text-center">
                            @if ($isFiltered)
                                <p class="text-sm font-bold text-ink">Produk tidak ditemukan.</p>
                                <p class="mt-1 text-xs text-stone-600">Tidak ada produk yang cocok dengan kata kunci atau kategori yang dipilih.</p>
                                <a href="{{ route('admin.products.index') }}" class="mt-4 inline-flex h-11 items-center rounded-lg border border-ink px-4 text-xs font-bold text-ink hover:bg-ink hover:text-white">
                                    Reset filter
                                </a>
                            @else
                                <p class="text-sm font-bold text-ink">Belum ada produk.</p>
                                <p class="mt-1 text-xs text-stone-600">Tambahkan layanan cetak atau barang ATK pertama agar tampil di katalog.</p>
                                <a href="{{ route('admin.products.create') }}" class="mt-4 inline-flex h-11 items-center rounded-lg border border-ink px-4 text-xs font-bold text-ink hover:bg-ink hover:text-white">
                                    Tambah produk pertama
                                </a>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $products->links('admin.partials.pagination') }}
    </div>
@endsection
