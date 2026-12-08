@extends('layouts.admin')

@section('title', 'Pengeluaran')
@section('header', 'Pengeluaran')

@php
    $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
@endphp

@section('content')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            @if ($expenses->total() > 0)
                <p class="text-lg font-extrabold text-stone-900">
                    Bulan ini <span class="tabular">{{ $rupiah($monthTotal) }}</span>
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

    @if ($expenses->isEmpty())
        <section class="mt-6 rounded-2xl border border-dashed border-stone-400 bg-white px-5 py-10 text-center">
            <h2 class="text-base font-extrabold text-stone-900">Belum ada pengeluaran yang dicatat.</h2>
            <p class="mx-auto mt-2 max-w-md text-sm text-stone-600">
                Mulai dari nota atau struk yang ada: tekan Catat pengeluaran, pilih tanggal dan kategori, lalu isi jumlahnya.
                Setelah itu laporan bisa menampilkan laba kotor (omzet dikurangi pengeluaran).
            </p>
            <a href="{{ route('admin.expenses.create') }}" class="mt-4 inline-flex h-11 items-center rounded-lg border border-ink px-4 text-sm font-bold text-ink hover:bg-ink hover:text-white">
                Catat pengeluaran pertama
            </a>
        </section>
    @else
        <ul class="mt-5 divide-y divide-stone-200 rounded-2xl border border-stone-200 bg-white" aria-label="Daftar pengeluaran">
            @foreach ($expenses as $expense)
                <li class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:gap-6 sm:px-5">
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-bold text-stone-600">{{ $expense->spent_on->translatedFormat('l, j F Y') }}</p>
                        <p class="mt-0.5 font-extrabold text-stone-900">{{ $expense->categoryLabel() }}</p>
                        @if ($expense->notes)
                            <p class="mt-0.5 break-words text-sm text-stone-700">{{ $expense->notes }}</p>
                        @endif
                    </div>
                    <p class="tabular text-lg font-extrabold text-ink sm:text-right">{{ $rupiah($expense->amount) }}</p>
                    <div class="flex gap-2">
                        <a href="{{ route('admin.expenses.edit', $expense) }}" class="inline-flex h-11 items-center rounded-lg border border-ink px-4 text-sm font-bold text-ink hover:bg-ink hover:text-white">
                            Ubah<span class="sr-only"> pengeluaran {{ $expense->categoryLabel() }} {{ $expense->spent_on->translatedFormat('j F Y') }}</span>
                        </a>
                        <form method="POST" action="{{ route('admin.expenses.destroy', $expense) }}" onsubmit="return confirm('Hapus pengeluaran {{ $expense->categoryLabel() }} {{ $rupiah($expense->amount) }} tanggal {{ $expense->spent_on->translatedFormat('j F Y') }}? Data yang dihapus tidak bisa dikembalikan.')">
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
