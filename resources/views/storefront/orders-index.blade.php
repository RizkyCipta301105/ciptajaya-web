@extends('layouts.storefront')

@section('title', 'Riwayat Transaksi - ' . ($siteSettings['site_name'] ?? 'Cipta Jaya Printing'))

@section('content')
    <div class="mx-auto max-w-7xl px-4 pb-20 pt-5 lg:pb-10">
        <nav aria-label="Breadcrumb" class="mb-4 flex flex-wrap items-center gap-x-1.5 text-xs text-stone-500">
            <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center hover:text-ink hover:underline">Beranda</a>
            <span>/</span>
            <span class="font-semibold text-stone-800">Riwayat Transaksi</span>
        </nav>

        <div class="mb-5 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-xl font-extrabold text-stone-900 sm:text-2xl">Riwayat Transaksi</h1>
                <p class="mt-0.5 text-sm text-stone-600">Pantau status pesanan cetak serta unggah atau unduh file desain Anda.</p>
            </div>
            <a href="{{ route('catalog.index') }}" class="inline-flex h-11 w-fit items-center rounded-lg bg-ink px-4 text-sm font-bold text-white hover:bg-ink-deep">
                + Pesan Produk Baru
            </a>
        </div>

        <x-verify-email-reminder />

        {{-- Filter Status --}}
        <div class="mb-5 flex flex-wrap gap-2">
            <a href="{{ route('orders.index') }}"
               class="inline-flex min-h-11 items-center rounded-full px-3.5 text-xs font-bold transition {{ $activeStatus === '' ? 'bg-ink text-white' : 'border border-stone-400 bg-white text-stone-700 hover:bg-stone-50' }}">
                Semua Status
            </a>
            @foreach ($statusLabels as $statusKey => $statusLabel)
                <a href="{{ route('orders.index', ['status' => $statusKey]) }}"
                   class="inline-flex min-h-11 items-center rounded-full px-3.5 text-xs font-bold transition {{ $activeStatus === $statusKey ? 'bg-magenta text-white' : 'border border-stone-400 bg-white text-stone-700 hover:bg-stone-50' }}">
                    {{ $statusLabel }}
                </a>
            @endforeach
        </div>

        @if ($orders->isEmpty())
            <div class="rounded-2xl border border-stone-200 bg-white p-10 text-center shadow-xs">
                <p class="text-base font-bold text-stone-900">Belum ada transaksi ditemukan</p>
                <p class="mt-1 text-sm text-stone-600">
                    {{ $activeStatus !== '' ? 'Tidak ada pesanan dengan status tersebut.' : 'Anda belum pernah melakukan pemesanan cetak.' }}
                </p>
                <a href="{{ route('catalog.index') }}" class="mt-4 inline-flex h-11 items-center rounded-xl bg-ink px-4 text-sm font-bold text-white hover:bg-ink-deep">
                    Mulai Belanja
                </a>
            </div>
        @else
            <p role="alert" data-pay-error hidden class="mb-4 rounded-xl border border-magenta bg-magenta-tint px-4 py-3 text-sm font-semibold text-magenta-deep"></p>

            <div tabindex="0" role="region" aria-labelledby="orders-caption" class="table-wrapper rounded-2xl border border-stone-200 bg-white shadow-xs">
                <table class="responsive-orders-table w-full border-collapse text-left text-sm">
                    <caption id="orders-caption" class="sr-only">Daftar riwayat pesanan cetak pelanggan</caption>
                    <thead class="border-b border-stone-200 bg-stone-50 text-xs font-bold text-stone-600">
                        <tr>
                            <th scope="col" class="px-4 py-3.5">No. Pesanan</th>
                            <th scope="col" class="px-4 py-3.5">Tanggal</th>
                            <th scope="col" class="px-4 py-3.5">Cara Bayar</th>
                            <th scope="col" class="px-4 py-3.5">Total</th>
                            <th scope="col" class="px-4 py-3.5">Pembayaran</th>
                            <th scope="col" class="px-4 py-3.5">Status Pesanan</th>
                            <th scope="col" class="px-4 py-3.5">Perkiraan Selesai</th>
                            <th scope="col" class="px-4 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($orders as $order)
                            <tr class="hover:bg-stone-50/60" data-payment-actions>
                                <th scope="row" class="px-4 py-3.5 font-extrabold text-ink">
                                    <a href="{{ route('orders.show', $order) }}" class="hover:underline">{{ $order->order_number }}</a>
                                    <span class="block text-xs font-normal text-stone-500">{{ $order->items_count }} item</span>
                                </th>
                                <td data-label="Tanggal" class="px-4 py-3.5 text-xs text-stone-600">
                                    {{ $order->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                                </td>
                                <td data-label="Cara Bayar" class="px-4 py-3.5 text-xs text-stone-700">
                                    {{ $order->paymentMethodLabel() }}
                                </td>
                                <td data-label="Total" class="px-4 py-3.5 whitespace-nowrap font-extrabold text-ink">
                                    Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                                </td>
                                <td data-label="Pembayaran" class="px-4 py-3.5">
                                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $order->paymentStatusBadgeClass() }}">
                                        {{ $order->paymentStatusLabel() }}
                                    </span>
                                    @if ($order->payment_type)
                                        <span class="mt-0.5 block text-xs text-stone-500">{{ $order->paymentTypeLabel() }}</span>
                                    @endif
                                </td>
                                <td data-label="Status Pesanan" class="px-4 py-3.5">
                                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $order->statusBadgeClass() }}">
                                        {{ $order->statusLabel() }}
                                    </span>
                                </td>
                                <td data-label="Perkiraan Selesai" class="px-4 py-3.5 text-xs font-bold text-ink">
                                    {{ $order->estimatedCompletionLabel() }}
                                    @isset($queuePositions[$order->id])
                                        <span class="block font-normal text-stone-700">Antrean ke-{{ $queuePositions[$order->id]['position'] }}</span>
                                    @endisset
                                </td>
                                <td data-label="Aksi" class="px-4 py-3.5 text-right">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                        @if ($order->canBePaid() && ! $order->isCashPayment())
                                            <button
                                                type="button"
                                                data-pay-order="{{ route('orders.pay', $order) }}"
                                                class="inline-flex min-h-11 items-center gap-1.5 rounded-lg bg-magenta px-3 text-xs font-bold text-white transition hover:bg-magenta-deep disabled:opacity-60 cursor-pointer"
                                            >
                                                <progress aria-label="Memuat pembayaran" class="loading-spinner" hidden></progress>
                                                <span>Bayar</span>
                                            </button>
                                        @elseif ($order->payment_status === \App\Models\Order::PAYMENT_PAID)
                                            <a href="{{ route('orders.receipt', $order) }}" class="inline-flex min-h-11 items-center rounded-lg border border-ink bg-white px-3 text-xs font-bold text-ink transition hover:bg-ink hover:text-white">
                                                Unduh Receipt
                                            </a>
                                        @endif
                                        <a href="{{ route('orders.show', $order) }}" class="inline-flex min-h-11 items-center rounded-lg border border-ink px-3 text-xs font-bold text-ink transition hover:bg-ink hover:text-white">
                                            Detail
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-5">
                {{ $orders->links() }}
            </div>
        @endif
    </div>
@endsection
