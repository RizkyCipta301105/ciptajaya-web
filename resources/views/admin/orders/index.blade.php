@extends('layouts.admin')

@section('title', 'Kelola Pesanan')
@section('header', 'Daftar Pesanan')

@php
    $isFiltered = $activeStatus !== '' || $activePaymentStatus !== '' || $search !== '';
@endphp

@section('content')
    <div class="mb-4 space-y-3 rounded-lg border border-stone-300 bg-white p-4">
        <div class="flex flex-col justify-between gap-3 xl:flex-row xl:items-center">
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.orders.index', array_filter(['payment_status' => $activePaymentStatus, 'q' => $search], fn ($v): bool => $v !== '')) }}"
                   @if ($activeStatus === '') aria-current="true" @endif
                   class="inline-flex min-h-11 items-center rounded-lg border px-3 text-xs font-bold {{ $activeStatus === '' ? 'border-ink bg-ink text-white' : 'border-stone-300 bg-white text-stone-700 hover:border-ink hover:text-ink' }}">
                    Semua pesanan
                </a>
                @foreach ($statusLabels as $key => $label)
                    <a href="{{ route('admin.orders.index', array_filter(['status' => $key, 'payment_status' => $activePaymentStatus, 'q' => $search], fn ($v): bool => $v !== '')) }}"
                       @if ($activeStatus === $key) aria-current="true" @endif
                       class="inline-flex min-h-11 items-center rounded-lg border px-3 text-xs font-bold {{ $activeStatus === $key ? 'border-magenta bg-magenta text-white' : 'border-stone-300 bg-white text-stone-700 hover:border-ink hover:text-ink' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <form
                method="GET"
                action="{{ route('admin.orders.index') }}"
                x-data="{ loading: false }"
                x-on:submit="loading = true"
                x-on:pageshow.window="loading = false"
                class="flex gap-2"
            >
                @if ($activeStatus !== '')
                    <input type="hidden" name="status" value="{{ $activeStatus }}">
                @endif
                @if ($activePaymentStatus !== '')
                    <input type="hidden" name="payment_status" value="{{ $activePaymentStatus }}">
                @endif
                <label for="order-search" class="sr-only">Cari nomor pesanan, nama, HP, atau email</label>
                <input
                    id="order-search"
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari no. pesanan, nama, HP..."
                    class="h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-xs focus:border-ink sm:w-56"
                >
                <button type="submit" x-bind:disabled="loading" x-bind:aria-busy="loading" class="inline-flex h-11 shrink-0 items-center rounded-lg bg-ink px-4 text-xs font-bold text-white hover:bg-ink-deep disabled:opacity-70 cursor-pointer">
                    <span x-show="! loading">Cari</span>
                    <span x-show="loading" x-cloak>Mencari...</span>
                </button>
            </form>
        </div>

        <div class="flex flex-wrap items-center gap-2 border-t border-dashed border-stone-300 pt-3">
            <span class="mr-1 text-xs font-bold text-stone-600">Pembayaran:</span>
            <a href="{{ route('admin.orders.index', array_filter(['status' => $activeStatus, 'q' => $search], fn ($v): bool => $v !== '')) }}"
               @if ($activePaymentStatus === '') aria-current="true" @endif
               class="inline-flex min-h-11 items-center rounded-lg border px-3 text-xs font-bold {{ $activePaymentStatus === '' ? 'border-ink bg-ink text-white' : 'border-stone-300 bg-white text-stone-700 hover:border-ink hover:text-ink' }}">
                Semua
            </a>
            @foreach ($paymentStatusLabels as $payKey => $payLabel)
                <a href="{{ route('admin.orders.index', array_filter(['status' => $activeStatus, 'payment_status' => $payKey, 'q' => $search], fn ($v): bool => $v !== '')) }}"
                   @if ($activePaymentStatus === $payKey) aria-current="true" @endif
                   class="inline-flex min-h-11 items-center rounded-lg border px-3 text-xs font-bold {{ $activePaymentStatus === $payKey ? 'border-magenta bg-magenta text-white' : 'border-stone-300 bg-white text-stone-700 hover:border-ink hover:text-ink' }}">
                    {{ $payLabel }}
                </a>
            @endforeach

            @if ($isFiltered)
                <a href="{{ route('admin.orders.index') }}" class="ml-auto inline-flex min-h-11 items-center text-xs font-bold text-magenta underline underline-offset-4 hover:text-magenta-deep">
                    Reset filter
                </a>
            @endif
        </div>
    </div>

    <div class="admin-table-wrapper rounded-lg border border-stone-300 bg-white">
        <table class="admin-responsive-table w-full border-collapse text-left text-sm">
            <thead class="border-b-2 border-ink bg-paper text-xs font-bold text-stone-700">
                <tr>
                    <th scope="col" class="px-3 py-3">No. pesanan</th>
                    <th scope="col" class="px-3 py-3">Pelanggan</th>
                    <th scope="col" class="px-3 py-3">Tanggal</th>
                    <th scope="col" class="px-3 py-3">Total</th>
                    <th scope="col" class="px-3 py-3">Pembayaran</th>
                    <th scope="col" class="px-3 py-3">Status</th>
                    <th scope="col" class="px-3 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-200">
                @forelse ($orders as $order)
                    <tr class="hover:bg-paper/60">
                        <td data-label="No. pesanan" class="px-3 py-3 font-extrabold text-ink">
                            <a href="{{ route('admin.orders.show', $order) }}" class="inline-flex min-h-11 items-center whitespace-nowrap hover:underline">{{ $order->order_number }}</a>
                            <span class="block text-xs font-medium text-stone-600">{{ $order->items_count }} item</span>
                        </td>
                        <td data-label="Pelanggan" class="px-3 py-3 text-xs">
                            <p class="font-bold text-ink">{{ $order->recipient_name }}</p>
                            <p class="max-w-[13rem] truncate text-stone-600" title="{{ $order->recipient_phone }}, {{ $order->user?->email }}">{{ $order->recipient_phone }}, {{ $order->user?->email }}</p>
                        </td>
                        <td data-label="Tanggal" class="whitespace-nowrap px-3 py-3 text-xs text-stone-600">
                            {{ $order->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                        </td>
                        <td data-label="Total" class="tabular whitespace-nowrap px-3 py-3 font-bold text-ink">
                            Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                        </td>
                        <td data-label="Pembayaran" class="px-3 py-3">
                            <span class="inline-flex whitespace-nowrap rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $order->paymentStatusBadgeClass() }}">
                                {{ $order->paymentStatusLabel() }}
                            </span>
                            <span class="mt-0.5 block text-xs text-stone-700">{{ $order->paymentMethodLabel() }}</span>
                            @if ($order->payment_type)
                                <span class="block text-xs text-stone-600">{{ $order->paymentTypeLabel() }}</span>
                            @endif
                        </td>
                        <td data-label="Status" class="px-3 py-3">
                            <span class="inline-flex whitespace-nowrap rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $order->statusBadgeClass() }}">
                                {{ $order->statusLabel() }}
                            </span>
                        </td>
                        <td data-actions class="px-3 py-3 text-right">
                            <a href="{{ route('admin.orders.show', $order) }}" class="inline-flex h-11 items-center whitespace-nowrap rounded-lg border border-ink px-3.5 text-xs font-bold text-ink hover:bg-ink hover:text-white">
                                Kelola
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td data-empty colspan="7" class="px-4 py-10 text-center">
                            @if ($isFiltered)
                                <p class="text-sm font-bold text-ink">Tidak ada pesanan yang cocok dengan filter ini.</p>
                                <p class="mt-1 text-xs text-stone-600">Coba ganti kata kunci pencarian atau hapus filter status dan pembayaran.</p>
                                <a href="{{ route('admin.orders.index') }}" class="mt-4 inline-flex h-11 items-center rounded-lg border border-ink px-4 text-xs font-bold text-ink hover:bg-ink hover:text-white">
                                    Reset filter
                                </a>
                            @else
                                <p class="text-sm font-bold text-ink">Belum ada pesanan masuk.</p>
                                <p class="mt-1 text-xs text-stone-600">Pesanan dari halaman checkout pelanggan akan tampil di daftar ini.</p>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $orders->links('admin.partials.pagination') }}
    </div>
@endsection
