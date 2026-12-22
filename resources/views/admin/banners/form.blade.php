@extends('layouts.admin')

@section('title', $banner->exists ? 'Edit Banner' : 'Tambah Banner')
@section('header', $banner->exists ? 'Edit Banner' : 'Tambah Banner Baru')

@php $isEdit = $banner->exists; @endphp

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.banners.index') }}" class="inline-flex min-h-11 items-center text-xs font-bold text-ink underline underline-offset-4 hover:text-magenta">
            Kembali ke daftar banner
        </a>
    </div>

    <form
        method="POST"
        action="{{ $isEdit ? route('admin.banners.update', $banner) : route('admin.banners.store') }}"
        enctype="multipart/form-data"
        x-data="{ loading: false }"
        x-on:submit="loading = true"
        x-on:pageshow.window="loading = false"
        class="max-w-2xl space-y-4 rounded-lg border border-stone-300 bg-white p-5 sm:p-6"
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="position" class="block text-xs font-bold text-stone-700">Posisi tampil *</label>
                <select id="position" name="position" class="mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-sm">
                    <option value="hero" @selected(old('position', $banner->position) === 'hero')>Banner utama</option>
                    <option value="promo" @selected(old('position', $banner->position) === 'promo')>Kartu promo beranda</option>
                </select>
            </div>
            <div>
                <label for="sort_order" class="block text-xs font-bold text-stone-700">Urutan</label>
                <input id="sort_order" type="number" min="0" name="sort_order" value="{{ old('sort_order', $banner->sort_order ?? 1) }}" class="tabular mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-sm">
            </div>
        </div>

        <div>
            <label for="title" class="block text-xs font-bold text-stone-700">Judul banner *</label>
            <input id="title" type="text" name="title" value="{{ old('title', $banner->title) }}" required class="mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-sm">
        </div>

        <div>
            <label for="subtitle" class="block text-xs font-bold text-stone-700">Subjudul</label>
            <input id="subtitle" type="text" name="subtitle" value="{{ old('subtitle', $banner->subtitle) }}" class="mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-sm">
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <label for="badge_text" class="block text-xs font-bold text-stone-700">Label singkat</label>
                <input id="badge_text" type="text" name="badge_text" value="{{ old('badge_text', $banner->badge_text) }}" placeholder="Info" class="mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-sm">
            </div>
            <div>
                <label for="cta_text" class="block text-xs font-bold text-stone-700">Teks tombol</label>
                <input id="cta_text" type="text" name="cta_text" value="{{ old('cta_text', $banner->cta_text) }}" placeholder="Lihat detail" class="mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-sm">
            </div>
            <div>
                <label for="cta_url" class="block text-xs font-bold text-stone-700">Link tujuan</label>
                <input id="cta_url" type="text" name="cta_url" value="{{ old('cta_url', $banner->cta_url) }}" placeholder="/katalog" class="mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-sm">
            </div>
        </div>

        <div>
            <label for="image" class="block text-xs font-bold text-stone-700">
                Gambar banner (JPG, PNG, WebP, maks. 4 MB) {{ $isEdit ? '(opsional jika tidak diganti)' : '*' }}
            </label>
            <input id="image" type="file" name="image" accept=".jpg,.jpeg,.png,.webp" {{ $isEdit ? '' : 'required' }} class="mt-1.5 block min-h-11 w-full py-3 text-xs">
            @if ($banner->image_path)
                <img src="{{ $banner->image_path }}" alt="Pratinjau {{ $banner->title }}" width="208" height="112" class="mt-3 h-28 w-52 rounded-md border border-stone-300 object-cover">
            @endif
        </div>

        <label class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $banner->is_active ?? true))>
            Banner aktif
        </label>

        <div class="border-t border-stone-200 pt-4">
            <button type="submit" x-bind:disabled="loading" x-bind:aria-busy="loading" class="inline-flex h-11 items-center justify-center rounded-lg bg-magenta px-6 text-sm font-bold text-white hover:bg-magenta-deep disabled:opacity-70 cursor-pointer">
                <span x-show="! loading">{{ $isEdit ? 'Simpan perubahan banner' : 'Simpan banner' }}</span>
                <span x-show="loading" x-cloak>Menyimpan...</span>
            </button>
        </div>
    </form>
@endsection
