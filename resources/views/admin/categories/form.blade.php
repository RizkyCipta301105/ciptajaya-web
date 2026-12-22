@extends('layouts.admin')

@section('title', $category->exists ? 'Edit Kategori' : 'Tambah Kategori')
@section('header', $category->exists ? 'Edit Kategori: ' . $category->name : 'Tambah Kategori Baru')

@php
    $isEdit = $category->exists;
    $iconChoices = ['flag' => 'Bendera / Spanduk', 'tag' => 'Tag / Stiker', 'id-card' => 'Kartu Nama / ID', 'document' => 'Dokumen / Poster', 'gift' => 'Merchandise', 'printer' => 'Printer Umum'];
@endphp

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.categories.index') }}" class="inline-flex min-h-11 items-center text-xs font-bold text-ink underline underline-offset-4 hover:text-magenta">
            Kembali ke daftar kategori
        </a>
    </div>

    <div class="grid gap-6 lg:grid-cols-12">
        {{-- Form Kategori --}}
        <div class="{{ $isEdit ? 'lg:col-span-6' : 'lg:col-span-8' }}">
            <form
                method="POST"
                action="{{ $isEdit ? route('admin.categories.update', $category) : route('admin.categories.store') }}"
                x-data="{ loading: false }"
                x-on:submit="loading = true"
                x-on:pageshow.window="loading = false"
                class="space-y-4 rounded-lg border border-stone-300 bg-white p-5"
            >
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <h2 class="border-b-2 border-ink pb-2.5 text-base font-black text-ink">Detail kategori</h2>

                <div>
                    <label for="name" class="block text-xs font-bold text-stone-700">Nama kategori *</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $category->name) }}" required class="mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-sm">
                </div>

                <div>
                    <label for="slug" class="block text-xs font-bold text-stone-700">Slug URL (opsional)</label>
                    <input id="slug" type="text" name="slug" value="{{ old('slug', $category->slug) }}" placeholder="Otomatis dari nama" class="mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-sm">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="icon" class="block text-xs font-bold text-stone-700">Ikon</label>
                        <select id="icon" name="icon" class="mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-sm">
                            @foreach ($iconChoices as $iconKey => $iconLabel)
                                <option value="{{ $iconKey }}" @selected(old('icon', $category->icon) === $iconKey)>{{ $iconLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="sort_order" class="block text-xs font-bold text-stone-700">Urutan tampil</label>
                        <input id="sort_order" type="number" min="0" name="sort_order" value="{{ old('sort_order', $category->sort_order ?? 0) }}" class="tabular mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-sm">
                    </div>
                </div>

                <div>
                    <label for="description" class="block text-xs font-bold text-stone-700">Deskripsi singkat</label>
                    <textarea id="description" name="description" rows="2" class="mt-1 w-full rounded-lg border border-stone-400 bg-white px-3 py-2 text-sm">{{ old('description', $category->description) }}</textarea>
                </div>

                <label class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active ?? true))>
                    Kategori aktif
                </label>

                <div class="border-t border-stone-200 pt-4">
                    <button type="submit" x-bind:disabled="loading" x-bind:aria-busy="loading" class="inline-flex h-11 items-center justify-center rounded-lg bg-ink px-5 text-sm font-bold text-white hover:bg-ink-deep disabled:opacity-70 cursor-pointer">
                        <span x-show="! loading">{{ $isEdit ? 'Simpan perubahan kategori' : 'Buat kategori' }}</span>
                        <span x-show="loading" x-cloak>Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- Manajemen Subkategori (Saat Edit Kategori) --}}
        @if ($isEdit)
            <div class="space-y-4 lg:col-span-6">
                <section aria-labelledby="subkategori-heading" class="rounded-lg border border-stone-300 bg-white p-5">
                    <h2 id="subkategori-heading" class="border-b-2 border-ink pb-2.5 text-base font-black text-ink">Subkategori di {{ $category->name }}</h2>

                    <div class="mt-4 space-y-3">
                        @forelse ($category->subcategories as $sub)
                            <div class="rounded-lg border border-stone-300 bg-paper/60 p-3">
                                <form
                                    method="POST"
                                    action="{{ route('admin.subcategories.update', $sub) }}"
                                    x-data="{ loading: false }"
                                    x-on:submit="loading = true"
                                    x-on:pageshow.window="loading = false"
                                    class="grid items-end gap-2 sm:grid-cols-12"
                                >
                                    @csrf
                                    @method('PUT')
                                    <div class="sm:col-span-5">
                                        <label for="sub-name-{{ $sub->id }}" class="block text-xs font-bold text-stone-700">Nama</label>
                                        <input id="sub-name-{{ $sub->id }}" type="text" name="name" value="{{ $sub->name }}" required class="mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-2.5 text-xs">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label for="sub-order-{{ $sub->id }}" class="block text-xs font-bold text-stone-700">Urutan</label>
                                        <input id="sub-order-{{ $sub->id }}" type="number" min="0" name="sort_order" value="{{ $sub->sort_order }}" class="tabular mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-2 text-xs">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="inline-flex min-h-11 min-w-11 items-center gap-1 text-xs font-semibold">
                                            <input type="checkbox" name="is_active" value="1" @checked($sub->is_active)> Aktif
                                        </label>
                                    </div>
                                    <div class="flex justify-end gap-1.5 sm:col-span-3">
                                        <button type="submit" x-bind:disabled="loading" x-bind:aria-busy="loading" class="inline-flex h-11 items-center rounded-lg bg-ink px-3 text-xs font-bold text-white hover:bg-ink-deep disabled:opacity-70 cursor-pointer">
                                            <span x-show="! loading">Simpan</span>
                                            <span x-show="loading" x-cloak>...</span>
                                        </button>
                                    </div>
                                </form>
                                <form
                                    method="POST"
                                    action="{{ route('admin.subcategories.destroy', $sub) }}"
                                    data-confirm="Hapus subkategori {{ $sub->name }}?"
                                    data-confirm-title="Hapus subkategori"
                                    data-confirm-button="Hapus"
                                    data-confirm-tone="danger"
                                    class="mt-2 text-right"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex h-11 items-center px-2 text-xs font-bold text-magenta-deep hover:underline cursor-pointer">Hapus subkategori</button>
                                </form>
                            </div>
                        @empty
                            <p class="text-xs text-stone-600">Belum ada subkategori.</p>
                        @endforelse
                    </div>

                    <form
                        method="POST"
                        action="{{ route('admin.subcategories.store', $category) }}"
                        x-data="{ loading: false }"
                        x-on:submit="loading = true"
                        x-on:pageshow.window="loading = false"
                        class="mt-4 border-t border-dashed border-stone-300 pt-4"
                    >
                        @csrf
                        <p class="text-xs font-bold text-ink">Tambah subkategori baru</p>
                        <div class="mt-2 grid items-end gap-2 sm:grid-cols-12">
                            <div class="sm:col-span-6">
                                <label for="new-sub-name" class="block text-xs font-bold text-stone-700">Nama subkategori</label>
                                <input id="new-sub-name" type="text" name="name" placeholder="Contoh: Spanduk Outdoor" required class="mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-xs">
                            </div>
                            <div class="sm:col-span-3">
                                <label for="new-sub-order" class="block text-xs font-bold text-stone-700">Urutan</label>
                                <input id="new-sub-order" type="number" min="0" name="sort_order" value="0" class="tabular mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-xs">
                            </div>
                            <div class="sm:col-span-3">
                                <input type="hidden" name="is_active" value="1">
                                <button type="submit" x-bind:disabled="loading" x-bind:aria-busy="loading" class="inline-flex h-11 w-full items-center justify-center rounded-lg bg-magenta px-3 text-xs font-bold text-white hover:bg-magenta-deep disabled:opacity-70 cursor-pointer">
                                    <span x-show="! loading">Tambah</span>
                                    <span x-show="loading" x-cloak>...</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </section>
            </div>
        @endif
    </div>
@endsection
