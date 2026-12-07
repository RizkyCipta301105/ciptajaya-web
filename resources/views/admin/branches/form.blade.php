@extends('layouts.admin')

@section('title', $branch->exists ? 'Edit Cabang' : 'Tambah Cabang')
@section('header', $branch->exists ? 'Edit Cabang: ' . $branch->name : 'Tambah Cabang Baru')

@php $isEdit = $branch->exists; @endphp

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.branches.index') }}" class="inline-flex min-h-11 items-center text-xs font-bold text-ink hover:underline">&larr; Kembali ke Daftar Cabang</a>
    </div>

    <form method="POST" action="{{ $isEdit ? route('admin.branches.update', $branch) : route('admin.branches.store') }}" class="max-w-2xl space-y-4 rounded-2xl border border-stone-200 bg-white p-5 shadow-2xs">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="name" class="block text-xs font-bold text-stone-700">Nama Cabang *</label>
                <input id="name" type="text" name="name" value="{{ old('name', $branch->name) }}" required class="mt-1 w-full h-11 rounded-lg border border-stone-400 px-3 text-sm">
            </div>
            <div>
                <label for="city" class="block text-xs font-bold text-stone-700">Kota *</label>
                <input id="city" type="text" name="city" value="{{ old('city', $branch->city) }}" required class="mt-1 w-full h-11 rounded-lg border border-stone-400 px-3 text-sm">
            </div>
        </div>

        <div>
            <label for="address" class="block text-xs font-bold text-stone-700">Alamat Lengkap *</label>
            <textarea id="address" name="address" rows="2" required class="mt-1 w-full rounded-lg border border-stone-400 px-3 py-2 text-sm">{{ old('address', $branch->address) }}</textarea>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="phone" class="block text-xs font-bold text-stone-700">Nomor Telepon *</label>
                <input id="phone" type="text" name="phone" value="{{ old('phone', $branch->phone) }}" required class="mt-1 w-full h-11 rounded-lg border border-stone-400 px-3 text-sm">
            </div>
            <div>
                <label for="whatsapp" class="block text-xs font-bold text-stone-700">Nomor WhatsApp (628...) *</label>
                <input id="whatsapp" type="text" name="whatsapp" value="{{ old('whatsapp', $branch->whatsapp) }}" placeholder="6281234567890" required class="mt-1 w-full h-11 rounded-lg border border-stone-400 px-3 text-sm">
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="operational_hours" class="block text-xs font-bold text-stone-700">Jam Operasional *</label>
                <input id="operational_hours" type="text" name="operational_hours" value="{{ old('operational_hours', $branch->operational_hours) }}" required class="mt-1 w-full h-11 rounded-lg border border-stone-400 px-3 text-sm">
            </div>
            <div>
                <label for="sort_order" class="block text-xs font-bold text-stone-700">Urutan</label>
                <input id="sort_order" type="number" min="0" name="sort_order" value="{{ old('sort_order', $branch->sort_order ?? 1) }}" class="mt-1 w-full h-11 rounded-lg border border-stone-400 px-3 text-sm">
            </div>
        </div>

        <div class="flex flex-wrap gap-x-6 gap-y-1">
            <label class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $branch->is_active ?? true))>
                Cabang Aktif
            </label>
            <label class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold">
                <input type="checkbox" name="is_main" value="1" @checked(old('is_main', $branch->is_main))>
                Cabang Utama
            </label>
        </div>

        <div class="pt-2">
            <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-ink px-6 text-sm font-bold text-white hover:bg-ink-deep cursor-pointer">
                {{ $isEdit ? 'Simpan Perubahan Cabang' : 'Simpan Cabang' }}
            </button>
        </div>
    </form>
@endsection
