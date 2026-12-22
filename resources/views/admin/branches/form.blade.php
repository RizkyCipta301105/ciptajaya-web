@extends('layouts.admin')

@section('title', $branch->exists ? 'Edit Cabang' : 'Tambah Cabang')
@section('header', $branch->exists ? 'Edit Cabang: ' . $branch->name : 'Tambah Cabang Baru')
@section('inline_errors', 'ya')

@php
    $isEdit = $branch->exists;
    $fieldClass = fn (string $field): string => 'mt-1 h-11 w-full rounded-lg border bg-white px-3 text-sm focus:border-ink '.($errors->has($field) ? 'border-magenta-deep' : 'border-stone-400');
@endphp

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.branches.index') }}" class="inline-flex min-h-11 items-center text-xs font-bold text-ink underline underline-offset-4 hover:text-magenta">
            Kembali ke daftar cabang
        </a>
    </div>

    @if ($errors->any())
        <p role="alert" class="mb-4 max-w-2xl rounded-lg border border-magenta bg-magenta-tint px-4 py-3 text-sm font-semibold text-magenta-deep">
            Data cabang belum tersimpan. Periksa isian yang ditandai di bawah.
        </p>
    @endif

    <form
        method="POST"
        action="{{ $isEdit ? route('admin.branches.update', $branch) : route('admin.branches.store') }}"
        x-data="{ loading: false }"
        x-on:submit="loading = true"
        x-on:pageshow.window="loading = false"
        class="max-w-2xl space-y-5 rounded-lg border border-stone-300 bg-white p-5 sm:p-6"
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="name" class="block text-xs font-bold text-stone-700">Nama cabang *</label>
                <input id="name" type="text" name="name" value="{{ old('name', $branch->name) }}" required @error('name') aria-invalid="true" aria-describedby="name-error" @enderror class="{{ $fieldClass('name') }}">
                @error('name')
                    <p id="name-error" class="mt-1 text-xs font-semibold text-magenta-deep">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="city" class="block text-xs font-bold text-stone-700">Kota *</label>
                <input id="city" type="text" name="city" value="{{ old('city', $branch->city) }}" required @error('city') aria-invalid="true" aria-describedby="city-error" @enderror class="{{ $fieldClass('city') }}">
                @error('city')
                    <p id="city-error" class="mt-1 text-xs font-semibold text-magenta-deep">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div>
            <label for="address" class="block text-xs font-bold text-stone-700">Alamat lengkap *</label>
            <textarea id="address" name="address" rows="2" required @error('address') aria-invalid="true" aria-describedby="address-error" @enderror class="mt-1 w-full rounded-lg border bg-white px-3 py-2 text-sm focus:border-ink {{ $errors->has('address') ? 'border-magenta-deep' : 'border-stone-400' }}">{{ old('address', $branch->address) }}</textarea>
            @error('address')
                <p id="address-error" class="mt-1 text-xs font-semibold text-magenta-deep">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="phone" class="block text-xs font-bold text-stone-700">Nomor telepon *</label>
                <input id="phone" type="text" name="phone" value="{{ old('phone', $branch->phone) }}" required @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror class="{{ $fieldClass('phone') }}">
                @error('phone')
                    <p id="phone-error" class="mt-1 text-xs font-semibold text-magenta-deep">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="whatsapp" class="block text-xs font-bold text-stone-700">Nomor WhatsApp (628...) *</label>
                <input id="whatsapp" type="text" name="whatsapp" value="{{ old('whatsapp', $branch->whatsapp) }}" placeholder="6281234567890" required @error('whatsapp') aria-invalid="true" aria-describedby="whatsapp-error" @enderror class="{{ $fieldClass('whatsapp') }}">
                @error('whatsapp')
                    <p id="whatsapp-error" class="mt-1 text-xs font-semibold text-magenta-deep">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div>
            <label for="google_maps_url" class="block text-xs font-bold text-stone-700">Link Google Maps (opsional)</label>
            <input
                id="google_maps_url"
                type="url"
                name="google_maps_url"
                value="{{ old('google_maps_url', $branch->google_maps_url) }}"
                placeholder="https://maps.google.com/..."
                aria-describedby="google_maps_url-hint @error('google_maps_url') google_maps_url-error @enderror"
                @error('google_maps_url') aria-invalid="true" @enderror
                class="{{ $fieldClass('google_maps_url') }}"
            >
            <p id="google_maps_url-hint" class="mt-1 text-xs text-stone-600">Dipakai untuk tombol Petunjuk arah di header dan footer toko.</p>
            @error('google_maps_url')
                <p id="google_maps_url-error" class="mt-1 text-xs font-semibold text-magenta-deep">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="operational_hours" class="block text-xs font-bold text-stone-700">Jam operasional *</label>
                <input id="operational_hours" type="text" name="operational_hours" value="{{ old('operational_hours', $branch->operational_hours) }}" required @error('operational_hours') aria-invalid="true" aria-describedby="operational_hours-error" @enderror class="{{ $fieldClass('operational_hours') }}">
                @error('operational_hours')
                    <p id="operational_hours-error" class="mt-1 text-xs font-semibold text-magenta-deep">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="sort_order" class="block text-xs font-bold text-stone-700">Urutan</label>
                <input id="sort_order" type="number" min="0" name="sort_order" value="{{ old('sort_order', $branch->sort_order ?? 1) }}" class="{{ $fieldClass('sort_order') }} tabular">
            </div>
        </div>

        <div class="flex flex-wrap gap-x-6 gap-y-1">
            <label class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $branch->is_active ?? true))>
                Cabang aktif
            </label>
            <label class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold">
                <input type="checkbox" name="is_main" value="1" @checked(old('is_main', $branch->is_main))>
                Cabang utama
            </label>
        </div>

        <div class="border-t border-stone-200 pt-4">
            <button type="submit" x-bind:disabled="loading" x-bind:aria-busy="loading" class="inline-flex h-11 items-center justify-center rounded-lg bg-ink px-6 text-sm font-bold text-white hover:bg-ink-deep disabled:opacity-70 cursor-pointer">
                <span x-show="! loading">{{ $isEdit ? 'Simpan perubahan cabang' : 'Simpan cabang' }}</span>
                <span x-show="loading" x-cloak>Menyimpan...</span>
            </button>
        </div>
    </form>
@endsection
