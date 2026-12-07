@extends('layouts.admin')

@section('title', $category->exists ? 'Edit Kategori' : 'Tambah Kategori')
@section('header', $category->exists ? 'Edit Kategori: ' . $category->name : 'Tambah Kategori Baru')

@php
    $isEdit = $category->exists;
    $iconChoices = ['flag' => 'Bendera / Spanduk', 'tag' => 'Tag / Stiker', 'id-card' => 'Kartu Nama / ID', 'document' => 'Dokumen / Poster', 'gift' => 'Merchandise', 'printer' => 'Printer Umum'];
@endphp

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.categories.index') }}" class="inline-flex min-h-11 items-center text-xs font-bold text-ink hover:underline">&larr; Kembali ke Daftar Kategori</a>
    </div>

    <div class="grid gap-6 lg:grid-cols-12">
        {{-- Form Kategori --}}
        <div class="{{ $isEdit ? 'lg:col-span-6' : 'lg:col-span-8' }}">
            <form method="POST" action="{{ $isEdit ? route('admin.categories.update', $category) : route('admin.categories.store') }}" class="space-y-4 rounded-2xl border border-stone-200 bg-white p-5 shadow-2xs">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div>
                    <label for="name" class="block text-xs font-bold text-stone-700">Nama Kategori *</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $category->name) }}" required class="mt-1 w-full h-11 rounded-lg border border-stone-400 px-3 text-sm">
                </div>

                <div>
                    <label for="slug" class="block text-xs font-bold text-stone-700">Slug URL (opsional)</label>
                    <input id="slug" type="text" name="slug" value="{{ old('slug', $category->slug) }}" placeholder="Otomatis dari nama" class="mt-1 w-full h-11 rounded-lg border border-stone-400 px-3 text-sm">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="icon" class="block text-xs font-bold text-stone-700">Ikon</label>
                        <select id="icon" name="icon" class="mt-1 w-full h-11 rounded-lg border border-stone-400 px-3 text-sm">
                            @foreach ($iconChoices as $iconKey => $iconLabel)
                                <option value="{{ $iconKey }}" @selected(old('icon', $category->icon) === $iconKey)>{{ $iconLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="sort_order" class="block text-xs font-bold text-stone-700">Urutan Tampil</label>
                        <input id="sort_order" type="number" min="0" name="sort_order" value="{{ old('sort_order', $category->sort_order ?? 0) }}" class="mt-1 w-full h-11 rounded-lg border border-stone-400 px-3 text-sm">
                    </div>
                </div>

                <div>
                    <label for="description" class="block text-xs font-bold text-stone-700">Deskripsi Singkat</label>
                    <textarea id="description" name="description" rows="2" class="mt-1 w-full rounded-lg border border-stone-400 px-3 py-2 text-sm">{{ old('description', $category->description) }}</textarea>
                </div>

                <label class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active ?? true))>
                    Kategori Aktif
                </label>

                <div class="pt-2">
                    <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-ink px-5 text-sm font-bold text-white hover:bg-ink-deep cursor-pointer">
                        {{ $isEdit ? 'Simpan Perubahan Kategori' : 'Buat Kategori' }}
                    </button>
                </div>
            </form>
        </div>

        {{-- Manajemen Subkategori (Saat Edit Kategori) --}}
        @if ($isEdit)
            <div class="space-y-4 lg:col-span-6">
                <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-2xs">
                    <h2 class="text-sm font-extrabold text-stone-900">Subkategori di {{ $category->name }}</h2>

                    <div class="mt-3 space-y-3">
                        @forelse ($category->subcategories as $sub)
                            <div class="rounded-xl border border-stone-200 bg-stone-50 p-3">
                                <form method="POST" action="{{ route('admin.subcategories.update', $sub) }}" class="grid items-center gap-2 sm:grid-cols-12">
                                    @csrf
                                    @method('PUT')
                                    <div class="sm:col-span-5">
                                        <input type="text" name="name" value="{{ $sub->name }}" required aria-label="Nama subkategori" class="w-full h-11 rounded-lg border border-stone-400 bg-white px-2.5 text-xs">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <input type="number" min="0" name="sort_order" value="{{ $sub->sort_order }}" aria-label="Urutan" class="w-full h-11 rounded-lg border border-stone-400 bg-white px-2 text-xs">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="inline-flex min-h-11 min-w-11 items-center gap-1 text-xs">
                                            <input type="checkbox" name="is_active" value="1" @checked($sub->is_active)> Aktif
                                        </label>
                                    </div>
                                    <div class="flex justify-end gap-1.5 sm:col-span-3">
                                        <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-ink px-2.5 text-xs font-bold text-white cursor-pointer">Simpan</button>
                                    </div>
                                </form>
                                <form method="POST" action="{{ route('admin.subcategories.destroy', $sub) }}" onsubmit="return confirm('Hapus subkategori ini?')" class="mt-2 text-right">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex min-h-11 items-center text-xs font-bold text-magenta hover:underline cursor-pointer">Hapus Subkategori</button>
                                </form>
                            </div>
                        @empty
                            <p class="text-xs text-stone-500">Belum ada subkategori.</p>
                        @endforelse
                    </div>

                    <form method="POST" action="{{ route('admin.subcategories.store', $category) }}" class="mt-4 border-t border-stone-100 pt-4">
                        @csrf
                        <p class="text-xs font-bold text-stone-800">+ Tambah Subkategori Baru</p>
                        <div class="mt-2 grid gap-2 sm:grid-cols-12">
                            <div class="sm:col-span-6">
                                <input type="text" name="name" placeholder="Nama Subkategori" required class="w-full h-11 rounded-lg border border-stone-400 px-3 text-xs">
                            </div>
                            <div class="sm:col-span-3">
                                <input type="number" min="0" name="sort_order" value="0" placeholder="Urutan" class="w-full h-11 rounded-lg border border-stone-400 px-3 text-xs">
                            </div>
                            <div class="sm:col-span-3">
                                <input type="hidden" name="is_active" value="1">
                                <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-magenta px-3 text-xs font-bold text-white cursor-pointer">Tambah</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
@endsection
