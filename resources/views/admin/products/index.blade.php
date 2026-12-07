@extends('layouts.admin')

@section('title', 'Kelola Produk')
@section('header', 'Daftar Produk Cetak')

@section('content')
    <div class="mb-4 flex flex-col justify-between gap-3 rounded-2xl border border-stone-200 bg-white p-4 shadow-2xs sm:flex-row sm:items-center">
        <form method="GET" action="{{ route('admin.products.index') }}" class="flex flex-wrap items-center gap-2">
            <label for="product-search" class="sr-only">Cari produk</label>
            <input
                id="product-search"
                type="search"
                name="q"
                value="{{ $search }}"
                placeholder="Cari nama atau SKU..."
                class="w-full h-11 rounded-lg border border-stone-400 px-3 text-xs focus:border-ink sm:w-52"
            >
            <select name="category_id" aria-label="Filter kategori" class="h-11 rounded-lg border border-stone-400 px-3 text-xs">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" @selected($categoryId === $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="inline-flex h-11 items-center rounded-lg bg-ink px-3.5 text-xs font-bold text-white cursor-pointer">Filter</button>
        </form>

        <a href="{{ route('admin.products.create') }}" class="w-fit inline-flex min-h-11 items-center rounded-xl bg-magenta px-4 text-xs font-bold text-white hover:bg-magenta-deep">
            + Tambah Produk
        </a>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-stone-200 bg-white shadow-2xs">
        <table class="w-full border-collapse text-left text-sm">
            <thead class="border-b border-stone-200 bg-stone-50 text-xs font-bold text-stone-600">
                <tr>
                    <th class="px-4 py-3">Produk</th>
                    <th class="px-4 py-3">Kategori</th>
                    <th class="px-4 py-3">Tipe</th>
                    <th class="px-4 py-3">Harga Dasar</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse ($products as $product)
                    <tr class="hover:bg-stone-50/70">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <img src="{{ $product->thumbnail ?: '/images/products/product-card.svg' }}" alt="{{ $product->name }}" class="h-11 w-11 rounded-lg border border-stone-200 object-cover">
                                <div>
                                    <p class="font-bold text-stone-900">{{ $product->name }}</p>
                                    <p class="text-xs text-stone-500">SKU: {{ $product->sku }} &bull; {{ $product->variants_count }} varian &bull; {{ $product->price_tiers_count }} jenjang</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-xs text-stone-700">
                            <p class="font-semibold">{{ $product->category?->name }}</p>
                            <p class="text-stone-500">{{ $product->subcategory?->name }}</p>
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <span class="rounded bg-stone-100 px-2 py-0.5 font-semibold text-stone-700">
                                {{ $product->isMeteran() ? 'Meteran' : 'Satuan' }} ({{ $product->unit_label }})
                            </span>
                        </td>
                        <td class="px-4 py-3 font-bold text-ink">
                            Rp {{ number_format($product->base_price, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <span class="rounded-full px-2.5 py-0.5 font-bold {{ $product->is_active ? 'bg-ink text-white' : 'bg-stone-100 text-stone-600' }}">
                                {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="inline-flex items-center gap-2">
                                <a href="{{ route('admin.products.edit', $product) }}" class="inline-flex min-h-11 items-center rounded-lg border border-ink px-3 text-xs font-bold text-ink hover:bg-ink hover:text-white">Edit</a>
                                <form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Hapus produk ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex min-h-11 items-center rounded-lg border border-magenta px-2.5 text-xs font-bold text-magenta hover:bg-magenta-tint cursor-pointer">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-sm text-stone-500">Produk tidak ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $products->links('admin.partials.pagination') }}
    </div>
@endsection
