@extends('layouts.admin')

@section('title', 'Kelola Kategori')
@section('header', 'Daftar Kategori & Subkategori')

@section('content')
    <div class="mb-4 flex justify-end">
        <a href="{{ route('admin.categories.create') }}" class="inline-flex min-h-11 items-center rounded-xl bg-magenta px-4 text-xs font-bold text-white hover:bg-magenta-deep">
            + Tambah Kategori
        </a>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-stone-200 bg-white shadow-2xs">
        <table class="w-full border-collapse text-left text-sm">
            <thead class="border-b border-stone-200 bg-stone-50 text-xs font-bold text-stone-600">
                <tr>
                    <th class="px-4 py-3">Kategori</th>
                    <th class="px-4 py-3">Ikon</th>
                    <th class="px-4 py-3">Urutan</th>
                    <th class="px-4 py-3">Subkategori &amp; Produk</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse ($categories as $category)
                    <tr class="hover:bg-stone-50/70">
                        <td class="px-4 py-3">
                            <p class="font-bold text-stone-900">{{ $category->name }}</p>
                            <p class="text-xs text-stone-500">/k/{{ $category->slug }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center gap-1.5 rounded-lg bg-stone-100 px-2.5 py-1 text-xs font-semibold text-ink">
                                <x-category-icon :icon="$category->icon" />
                                {{ $category->icon ?: 'printer' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-xs font-bold text-stone-700">{{ $category->sort_order }}</td>
                        <td class="px-4 py-3 text-xs text-stone-600">
                            {{ $category->subcategories_count }} subkategori &bull; {{ $category->products_count }} produk
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <span class="rounded-full px-2.5 py-0.5 font-bold {{ $category->is_active ? 'bg-ink text-white' : 'bg-stone-100 text-stone-600' }}">
                                {{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="inline-flex items-center gap-2">
                                <a href="{{ route('admin.categories.edit', $category) }}" class="inline-flex min-h-11 items-center rounded-lg border border-ink px-3 text-xs font-bold text-ink hover:bg-ink hover:text-white">
                                    Edit &amp; Subkategori
                                </a>
                                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Hapus kategori ini beserta seluruh produk di dalamnya?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex min-h-11 items-center rounded-lg border border-magenta px-2.5 text-xs font-bold text-magenta hover:bg-magenta-tint cursor-pointer">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-sm text-stone-500">Belum ada kategori.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
