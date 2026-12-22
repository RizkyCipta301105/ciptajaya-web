@extends('layouts.admin')

@section('title', 'Kelola Kategori')
@section('header', 'Daftar Kategori & Subkategori')

@section('content')
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-stone-600">Susunan kategori dan ikon yang muncul di navigasi dan beranda toko.</p>
        <a href="{{ route('admin.categories.create') }}" class="inline-flex h-11 w-fit shrink-0 items-center rounded-lg bg-magenta px-4 text-sm font-bold text-white hover:bg-magenta-deep">
            Tambah kategori
        </a>
    </div>

    <div class="admin-table-wrapper rounded-lg border border-stone-300 bg-white">
        <table class="admin-responsive-table w-full border-collapse text-left text-sm">
            <thead class="border-b-2 border-ink bg-paper text-xs font-bold text-stone-700">
                <tr>
                    <th scope="col" class="px-4 py-3">Kategori</th>
                    <th scope="col" class="px-4 py-3">Ikon</th>
                    <th scope="col" class="px-4 py-3">Urutan</th>
                    <th scope="col" class="px-4 py-3">Subkategori &amp; produk</th>
                    <th scope="col" class="px-4 py-3">Status</th>
                    <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-200">
                @forelse ($categories as $category)
                    <tr class="hover:bg-paper/60">
                        <td data-label="Kategori" class="px-4 py-3">
                            <p class="font-bold text-ink">{{ $category->name }}</p>
                            <p class="text-xs text-stone-600">/k/{{ $category->slug }}</p>
                        </td>
                        <td data-label="Ikon" class="px-4 py-3">
                            <span class="inline-flex items-center gap-1.5 rounded-md border border-stone-300 bg-paper px-2.5 py-1 text-xs font-semibold text-ink">
                                <x-category-icon :icon="$category->icon" />
                                {{ $category->icon ?: 'printer' }}
                            </span>
                        </td>
                        <td data-label="Urutan" class="tabular px-4 py-3 text-xs font-bold text-stone-700">{{ $category->sort_order }}</td>
                        <td data-label="Isi" class="tabular px-4 py-3 text-xs text-stone-700">
                            {{ $category->subcategories_count }} subkategori, {{ $category->products_count }} produk
                        </td>
                        <td data-label="Status" class="px-4 py-3 text-xs">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 font-bold {{ $category->is_active ? 'bg-ink text-white' : 'bg-stone-200 text-stone-700' }}">
                                {{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td data-actions class="px-4 py-3 text-right">
                            <div class="inline-flex flex-wrap items-center gap-2">
                                <a href="{{ route('admin.categories.edit', $category) }}" class="inline-flex h-11 items-center rounded-lg border border-ink px-3 text-xs font-bold text-ink hover:bg-ink hover:text-white">
                                    Ubah &amp; subkategori
                                </a>
                                <form
                                    method="POST"
                                    action="{{ route('admin.categories.destroy', $category) }}"
                                    data-confirm="Hapus kategori {{ $category->name }} beserta seluruh produk di dalamnya?"
                                    data-confirm-title="Hapus kategori"
                                    data-confirm-button="Hapus kategori"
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
                            <p class="text-sm font-bold text-ink">Belum ada kategori.</p>
                            <p class="mt-1 text-xs text-stone-600">Buat kategori untuk mengelompokkan layanan cetak dan produk toko.</p>
                            <a href="{{ route('admin.categories.create') }}" class="mt-4 inline-flex h-11 items-center rounded-lg border border-ink px-4 text-xs font-bold text-ink hover:bg-ink hover:text-white">
                                Tambah kategori pertama
                            </a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
