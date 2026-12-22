@extends('layouts.admin')

@section('title', 'Pengeluaran')
@section('header', 'Pengeluaran')

@php
    $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
@endphp

@section('content')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            @if ($hasAnyExpense)
                <p class="text-lg font-black text-ink">
                    @if ($isFiltered)
                        Total sesuai filter <span class="tabular">{{ $rupiah($filteredTotal) }}</span>
                    @else
                        Bulan ini <span class="tabular">{{ $rupiah($monthTotal) }}</span>
                    @endif
                </p>
            @endif
            <p class="max-w-2xl text-sm text-stone-600">
                Biaya toko seperti bahan, listrik, perawatan mesin, dan bayar mitra spanduk.
                Totalnya dipakai di halaman Laporan untuk menghitung laba kotor.
            </p>
        </div>
        <a href="{{ route('admin.expenses.create') }}" class="inline-flex h-11 shrink-0 items-center justify-center rounded-lg bg-magenta px-4 text-sm font-bold text-white hover:bg-magenta-deep">
            Catat pengeluaran
        </a>
    </div>

    @if ($hasAnyExpense || $isFiltered)
        <form
            method="GET"
            action="{{ route('admin.expenses.index') }}"
            x-data="{ loading: false }"
            x-on:submit="loading = true"
            x-on:pageshow.window="loading = false"
            class="mt-5 grid gap-3 rounded-lg border border-stone-300 bg-white p-4 sm:grid-cols-2 lg:grid-cols-[12rem_11rem_minmax(0,1fr)_auto] lg:items-end"
        >
            <div>
                <label for="expense-kategori" class="block text-xs font-bold text-stone-700">Kategori</label>
                <select id="expense-kategori" name="kategori" class="mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-xs font-semibold focus:border-ink">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $key => $label)
                        <option value="{{ $key }}" @selected($activeCategory === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="expense-bulan" class="block text-xs font-bold text-stone-700">Bulan</label>
                <input
                    id="expense-bulan"
                    type="month"
                    name="bulan"
                    value="{{ $activeMonth }}"
                    class="mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-xs focus:border-ink"
                >
            </div>

            <div>
                <label for="expense-search" class="block text-xs font-bold text-stone-700">Cari catatan</label>
                <input
                    id="expense-search"
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Contoh: HVS, tinta, servis..."
                    class="mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-xs focus:border-ink"
                >
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" x-bind:disabled="loading" x-bind:aria-busy="loading" class="inline-flex h-11 flex-1 items-center justify-center rounded-lg bg-ink px-4 text-xs font-bold text-white hover:bg-ink-deep disabled:opacity-70 lg:flex-none cursor-pointer">
                    <span x-show="! loading">Filter</span>
                    <span x-show="loading" x-cloak>Memuat...</span>
                </button>
                @if ($isFiltered)
                    <a href="{{ route('admin.expenses.index') }}" class="inline-flex h-11 items-center rounded-lg border border-stone-400 px-3 text-xs font-bold text-stone-700 hover:border-ink hover:text-ink">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    @endif

    @if (! $hasAnyExpense && ! $isFiltered)
        <section class="mt-6 rounded-lg border border-dashed border-stone-400 bg-white px-5 py-10 text-center">
            <h2 class="text-base font-black text-ink">Belum ada pengeluaran yang dicatat.</h2>
            <p class="mx-auto mt-2 max-w-md text-sm text-stone-600">
                Mulai dari nota atau struk yang ada: tekan Catat pengeluaran, pilih tanggal dan kategori, lalu isi jumlahnya.
                Setelah itu laporan bisa menampilkan laba kotor (omzet dikurangi pengeluaran).
            </p>
            <a href="{{ route('admin.expenses.create') }}" class="mt-4 inline-flex h-11 items-center rounded-lg border border-ink px-4 text-sm font-bold text-ink hover:bg-ink hover:text-white">
                Catat pengeluaran pertama
            </a>
        </section>
    @elseif ($expenses->isEmpty())
        <section class="mt-6 rounded-lg border border-dashed border-stone-400 bg-white px-5 py-10 text-center">
            <h2 class="text-base font-black text-ink">Tidak ada pengeluaran yang cocok dengan filter ini.</h2>
            <p class="mx-auto mt-2 max-w-md text-sm text-stone-600">
                Coba ubah kategori, pilih bulan lain, atau hapus kata kunci pencarian.
            </p>
            <a href="{{ route('admin.expenses.index') }}" class="mt-4 inline-flex h-11 items-center rounded-lg border border-ink px-4 text-sm font-bold text-ink hover:bg-ink hover:text-white">
                Reset filter
            </a>
        </section>
    @else
        <ul class="mt-5 divide-y divide-stone-200 rounded-lg border border-stone-300 bg-white" aria-label="Daftar pengeluaran">
            @foreach ($expenses as $expense)
                <li class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:gap-6 sm:px-5">
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-bold text-stone-600">{{ $expense->spent_on->translatedFormat('l, j F Y') }}</p>
                        <p class="mt-0.5 font-extrabold text-ink">{{ $expense->categoryLabel() }}</p>
                        @if ($expense->notes)
                            <p class="mt-0.5 break-words text-sm text-stone-700">{{ $expense->notes }}</p>
                        @endif
                    </div>
                    <p class="tabular text-lg font-black text-ink sm:text-right">{{ $rupiah($expense->amount) }}</p>
                    <div class="flex gap-2">
                        <a href="{{ route('admin.expenses.edit', $expense) }}" class="inline-flex h-11 items-center rounded-lg border border-ink px-4 text-sm font-bold text-ink hover:bg-ink hover:text-white">
                            Ubah<span class="sr-only"> pengeluaran {{ $expense->categoryLabel() }} {{ $expense->spent_on->translatedFormat('j F Y') }}</span>
                        </a>
                        <form
                            method="POST"
                            action="{{ route('admin.expenses.destroy', $expense) }}"
                            data-confirm="Hapus pengeluaran {{ $expense->categoryLabel() }} {{ $rupiah($expense->amount) }} tanggal {{ $expense->spent_on->translatedFormat('j F Y') }}? Data yang dihapus tidak bisa dikembalikan."
                            data-confirm-title="Hapus pengeluaran"
                            data-confirm-button="Hapus pengeluaran"
                            data-confirm-tone="danger"
                        >
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex h-11 items-center rounded-lg border border-magenta px-4 text-sm font-bold text-magenta-deep hover:bg-magenta-tint cursor-pointer">
                                Hapus<span class="sr-only"> pengeluaran {{ $expense->categoryLabel() }} {{ $expense->spent_on->translatedFormat('j F Y') }}</span>
                            </button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>

        <div class="mt-4">
            {{ $expenses->links('admin.partials.pagination') }}
        </div>
    @endif
@endsection
