@extends('layouts.admin')

@php $isEdit = $expense->exists; @endphp

@section('title', $isEdit ? 'Ubah Pengeluaran' : 'Catat Pengeluaran')
@section('header', $isEdit ? 'Ubah Pengeluaran' : 'Catat Pengeluaran')
@section('inline_errors', 'ya')

@php
    $fieldClass = fn (string $field): string => 'mt-1 w-full rounded-lg border bg-white px-3 text-sm focus:border-ink '.($errors->has($field) ? 'border-magenta-deep' : 'border-stone-500');
@endphp

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.expenses.index') }}" class="inline-flex min-h-11 items-center text-xs font-bold text-ink underline underline-offset-4 hover:text-magenta">Kembali ke daftar pengeluaran</a>
    </div>

    @if ($errors->any())
        <p role="alert" class="mb-4 max-w-2xl rounded-lg border border-magenta bg-magenta-tint px-4 py-3 text-sm font-semibold text-magenta-deep">
            Pengeluaran belum tersimpan. Periksa isian yang ditandai di bawah.
        </p>
    @endif

    <form
        method="POST"
        action="{{ $isEdit ? route('admin.expenses.update', $expense) : route('admin.expenses.store') }}"
        x-data="{ loading: false }"
        x-on:submit="loading = true"
        x-on:pageshow.window="loading = false"
        class="max-w-2xl space-y-5 rounded-lg border border-stone-300 bg-white p-5 sm:p-6"
        novalidate
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="spent_on" class="block text-sm font-bold text-stone-800">Tanggal</label>
                <input
                    id="spent_on" name="spent_on" type="date" required
                    max="{{ now('Asia/Jakarta')->toDateString() }}"
                    value="{{ old('spent_on', $expense->spent_on?->toDateString()) }}"
                    @error('spent_on') aria-invalid="true" aria-describedby="spent_on-error" @enderror
                    class="{{ $fieldClass('spent_on') }} h-11"
                >
                @error('spent_on')
                    <p id="spent_on-error" class="mt-1 text-xs font-semibold text-magenta-deep">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="category" class="block text-sm font-bold text-stone-800">Kategori</label>
                <select
                    id="category" name="category" required
                    @error('category') aria-invalid="true" aria-describedby="category-error" @enderror
                    class="{{ $fieldClass('category') }} h-11"
                >
                    <option value="" disabled @selected(old('category', $expense->category) === null)>Pilih kategori</option>
                    @foreach ($categories as $key => $label)
                        <option value="{{ $key }}" @selected(old('category', $expense->category) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('category')
                    <p id="category-error" class="mt-1 text-xs font-semibold text-magenta-deep">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div>
            <label for="amount" class="block text-sm font-bold text-stone-800">Jumlah (Rp)</label>
            <input
                id="amount" name="amount" type="text" inputmode="numeric" autocomplete="off" required
                value="{{ old('amount', $expense->amount) }}"
                aria-describedby="amount-hint @error('amount') amount-error @enderror"
                @error('amount') aria-invalid="true" @enderror
                class="{{ $fieldClass('amount') }} tabular h-11 sm:max-w-xs"
            >
            <p id="amount-hint" class="mt-1 text-xs text-stone-600">Angka rupiah tanpa koma. Titik ribuan boleh, misalnya 150.000.</p>
            @error('amount')
                <p id="amount-error" class="mt-1 text-xs font-semibold text-magenta-deep">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="notes" class="block text-sm font-bold text-stone-800">Catatan</label>
            <textarea
                id="notes" name="notes" rows="3" maxlength="500"
                aria-describedby="notes-hint @error('notes') notes-error @enderror"
                @error('notes') aria-invalid="true" @enderror
                class="{{ $fieldClass('notes') }} py-2"
            >{{ old('notes', $expense->notes) }}</textarea>
            <p id="notes-hint" class="mt-1 text-xs text-stone-600">Boleh kosong, kecuali untuk kategori Lainnya. Contoh: kertas HVS A4 5 rim.</p>
            @error('notes')
                <p id="notes-error" class="mt-1 text-xs font-semibold text-magenta-deep">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex flex-col gap-2 border-t border-stone-200 pt-4 sm:flex-row">
            <button type="submit" x-bind:disabled="loading" x-bind:aria-busy="loading" class="inline-flex h-11 items-center justify-center rounded-lg bg-ink px-5 text-sm font-bold text-white hover:bg-ink-deep disabled:opacity-70 cursor-pointer">
                <span x-show="! loading">{{ $isEdit ? 'Simpan perubahan' : 'Simpan pengeluaran' }}</span>
                <span x-show="loading" x-cloak>Menyimpan...</span>
            </button>
            <a href="{{ route('admin.expenses.index') }}" class="inline-flex h-11 items-center justify-center rounded-lg border border-stone-400 px-5 text-sm font-bold text-stone-700 hover:border-ink hover:text-ink">
                Batal
            </a>
        </div>
    </form>
@endsection
