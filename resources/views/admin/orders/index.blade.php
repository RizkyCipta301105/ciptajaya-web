@extends('layouts.admin')

@section('title', 'Kelola Pesanan')
@section('header', 'Daftar Pesanan')

@section('content')
    <div class="mb-4 space-y-3 rounded-2xl border border-stone-200 bg-white p-4 shadow-2xs">
        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.orders.index', ['payment_status' => $activePaymentStatus, 'q' => $search]) }}"
                   class="inline-flex min-h-11 items-center rounded-full px-3 text-xs font-bold {{ $activeStatus === '' ? 'bg-ink text-white' : 'bg-stone-100 text-stone-700 hover:bg-stone-200' }}">
                    Semua Pesanan
                </a>
                @foreach ($statusLabels as $key => $label)
                    <a href="{{ route('admin.orders.index', ['status' => $key, 'payment_status' => $activePaymentStatus, 'q' => $search]) }}"
                       class="inline-flex min-h-11 items-center rounded-full px-3 text-xs font-bold {{ $activeStatus === $key ? 'bg-magenta text-white' : 'bg-stone-100 text-stone-700 hover:bg-stone-200' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('admin.orders.index') }}" class="flex gap-2">
                @if ($activeStatus !== '')
                    <input type="hidden" name="status" value="{{ $activeStatus }}">
                @endif
                @if ($activePaymentStatus !== '')
                    <input type="hidden" name="payment_status" value="{{ $activePaymentStatus }}">
                @endif
                <label for="order-search" class="sr-only">Cari nomor order</label>
                <input
                    id="order-search"
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari no. order, nama, HP..."
                    class="w-full h-11 rounded-lg border border-stone-400 px-3 text-xs focus:border-ink sm:w-56"
                >
                <button type="submit" class="inline-flex h-11 items-center rounded-lg bg-ink px-3.5 text-xs font-bold text-white cursor-pointer">Cari</button>
            </form>
        </div>

        <div class="flex flex-wrap items-center gap-2 border-t border-stone-100 pt-2.5">
            <span class="mr-1 text-xs font-bold text-stone-600">Pembayaran:</span>
            <a href="{{ route('admin.orders.index', ['status' => $activeStatus, 'q' => $search]) }}"
               class="inline-flex min-h-11 items-center rounded-full px-3 text-xs font-bold {{ $activePaymentStatus === '' ? 'bg-stone-800 text-white' : 'bg-stone-100 text-stone-700 hover:bg-stone-200' }}">
                Semua
            </a>
            @foreach ($paymentStatusLabels as $payKey => $payLabel)
                <a href="{{ route('admin.orders.index', ['status' => $activeStatus, 'payment_status' => $payKey, 'q' => $search]) }}"
                   class="inline-flex min-h-11 items-center rounded-full px-3 text-xs font-bold {{ $activePaymentStatus === $payKey ? 'bg-magenta text-white' : 'bg-stone-100 text-stone-700 hover:bg-stone-200' }}">
                    {{ $payLabel }}
                </a>
            @endforeach
        </div>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-stone-200 bg-white shadow-2xs">
        <table class="w-full border-collapse text-left text-sm">
            <thead class="border-b border-stone-200 bg-stone-50 text-xs font-bold text-stone-600">
                <tr>
                    <th class="px-4 py-3">No. Order</th>
                    <th class="px-4 py-3">Pelanggan</th>
                    <th class="px-4 py-3">Pengiriman</th>
                    <th class="px-4 py-3">Tanggal</th>
                    <th class="px-4 py-3">Total</th>
                    <th class="px-4 py-3">Pembayaran</th>
                    <th class="px-4 py-3">Status Pesanan</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse ($orders as $order)
                    <tr class="hover:bg-stone-50/70">
                        <td class="px-4 py-3 font-extrabold text-ink">
                            <a href="{{ route('admin.orders.show', $order) }}" class="inline-flex min-h-11 items-center whitespace-nowrap hover:underline">{{ $order->order_number }}</a>
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <p class="font-bold text-stone-900">{{ $order->recipient_name }}</p>
                            <p class="text-stone-500">{{ $order->recipient_phone }} &bull; {{ $order->user?->email }}</p>
                        </td>
                        <td class="px-4 py-3 text-xs text-stone-700">
                            {{ $order->isPickup() ? 'Ambil di Cabang' : 'Kirim ke Alamat' }}
                            <span class="block text-stone-500">{{ $order->items_count }} item</span>
                        </td>
                        <td class="px-4 py-3 text-xs text-stone-600">
                            {{ $order->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap font-bold text-ink">
                            Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $order->paymentStatusBadgeClass() }}">
                                {{ $order->paymentStatusLabel() }}
                            </span>
                            <span class="mt-0.5 block text-xs text-stone-500">{{ $order->paymentTypeLabel() }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $order->statusBadgeClass() }}">
                                {{ $order->statusLabel() }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.orders.show', $order) }}" class="inline-flex min-h-11 items-center rounded-lg border border-ink px-3 text-xs font-bold text-ink hover:bg-ink hover:text-white">
                                Kelola
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-8 text-center text-sm text-stone-500">Tidak ada pesanan yang cocok.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $orders->links('admin.partials.pagination') }}
    </div>
@endsection
