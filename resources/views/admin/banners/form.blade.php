@extends('layouts.admin')

@section('title', $banner->exists ? 'Edit Banner' : 'Tambah Banner')
@section('header', $banner->exists ? 'Edit Banner' : 'Tambah Banner Baru')

@php $isEdit = $banner->exists; @endphp

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.banners.index') }}" class="inline-flex min-h-11 items-center text-xs font-bold text-ink hover:underline">&larr; Kembali ke Daftar Banner</a>
    </div>

    <form method="POST" action="{{ $isEdit ? route('admin.banners.update', $banner) : route('admin.banners.store') }}" enctype="multipart/form-data" class="max-w-2xl space-y-4 rounded-2xl border border-stone-200 bg-white p-5 shadow-2xs">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="position" class="block text-xs font-bold text-stone-700">Posisi Tampil *</label>
                <select id="position" name="position" class="mt-1 w-full h-11 rounded-lg border border-stone-400 px-3 text-sm">
                    <option value="hero" @selected(old('position', $banner->position) === 'hero')>Hero Slider Utama</option>
                    <option value="promo" @selected(old('position', $banner->position) === 'promo')>Kartu Promo Beranda</option>
                </select>
            </div>
            <div>
                <label for="sort_order" class="block text-xs font-bold text-stone-700">Urutan</label>
                <input id="sort_order" type="number" min="0" name="sort_order" value="{{ old('sort_order', $banner->sort_order ?? 1) }}" class="mt-1 w-full h-11 rounded-lg border border-stone-400 px-3 text-sm">
            </div>
        </div>

        <div>
            <label for="title" class="block text-xs font-bold text-stone-700">Judul Banner *</label>
            <input id="title" type="text" name="title" value="{{ old('title', $banner->title) }}" required class="mt-1 w-full h-11 rounded-lg border border-stone-400 px-3 text-sm">
        </div>

        <div>
            <label for="subtitle" class="block text-xs font-bold text-stone-700">Subjudul</label>
            <input id="subtitle" type="text" name="subtitle" value="{{ old('subtitle', $banner->subtitle) }}" class="mt-1 w-full h-11 rounded-lg border border-stone-400 px-3 text-sm">
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <label for="badge_text" class="block text-xs font-bold text-stone-700">Label Badge</label>
                <input id="badge_text" type="text" name="badge_text" value="{{ old('badge_text', $banner->badge_text) }}" placeholder="PROMO" class="mt-1 w-full h-11 rounded-lg border border-stone-400 px-3 text-sm">
            </div>
            <div>
                <label for="cta_text" class="block text-xs font-bold text-stone-700">Teks Tombol</label>
                <input id="cta_text" type="text" name="cta_text" value="{{ old('cta_text', $banner->cta_text) }}" placeholder="Pesan Sekarang" class="mt-1 w-full h-11 rounded-lg border border-stone-400 px-3 text-sm">
            </div>
            <div>
                <label for="cta_url" class="block text-xs font-bold text-stone-700">Link Tujuan</label>
                <input id="cta_url" type="text" name="cta_url" value="{{ old('cta_url', $banner->cta_url) }}" placeholder="/katalog" class="mt-1 w-full h-11 rounded-lg border border-stone-400 px-3 text-sm">
            </div>
        </div>

        <div>
            <label for="image" class="block text-xs font-bold text-stone-700">
                Gambar Banner (JPG, PNG, WebP, Maks. 4 MB) {{ $isEdit ? '(opsional jika tidak diganti)' : '*' }}
            </label>
            <input id="image" type="file" name="image" accept=".jpg,.jpeg,.png,.webp" {{ $isEdit ? '' : 'required' }} class="mt-1.5 block min-h-11 w-full py-3 text-xs">
            @if ($banner->image_path)
                <img src="{{ $banner->image_path }}" alt="Preview" class="mt-3 h-28 w-52 rounded-xl border border-stone-200 object-cover">
            @endif
        </div>

        <label class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $banner->is_active ?? true))>
            Banner Aktif
        </label>

        <div class="pt-2">
            <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-magenta px-6 text-sm font-bold text-white hover:bg-magenta-deep cursor-pointer">
                {{ $isEdit ? 'Simpan Perubahan Banner' : 'Simpan Banner' }}
            </button>
        </div>
    </form>
@endsection
