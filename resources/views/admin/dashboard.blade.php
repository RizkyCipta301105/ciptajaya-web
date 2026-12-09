@extends('layouts.admin')

@section('title', 'Dashboard')
@section('header', 'Dashboard Ringkasan')

@section('content')
    {{-- KPI Cards --}}
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-2xs">
            <p class="text-xs font-bold text-stone-500">Order Hari Ini</p>
            <p class="mt-2 text-3xl font-extrabold text-ink">{{ number_format($ordersTodayCount) }}</p>
            <p class="mt-1 text-xs text-stone-500">Pesanan masuk hari ini (WIB)</p>
        </div>

        <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-2xs">
            <p class="text-xs font-bold text-stone-500">Pendapatan Hari Ini</p>
            <p class="mt-2 text-3xl font-extrabold text-ink">Rp {{ number_format($revenueToday, 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-stone-500">Pesanan yang lunas hari ini (WIB)</p>
        </div>

        <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-2xs">
            <p class="text-xs font-bold text-stone-500">Pendapatan Bulan Ini</p>
            <p class="mt-2 text-3xl font-extrabold text-ink">Rp {{ number_format($revenueMonth, 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-stone-500">Akumulasi bulan berjalan (WIB)</p>
        </div>
    </div>

    {{-- Jumlah Order per Status --}}
    <section class="mt-6 rounded-2xl border border-stone-200 bg-white p-5 shadow-2xs">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-sm font-extrabold text-stone-900">Ringkasan Status Pesanan</h2>
            <a href="{{ route('admin.orders.index') }}" class="inline-flex min-h-11 items-center text-xs font-bold text-ink hover:underline">Kelola Semua Pesanan &rarr;</a>
        </div>

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-7">
            @foreach ($statusCounts as $item)
                <a href="{{ route('admin.orders.index', ['status' => $item['key']]) }}" class="rounded-xl border border-stone-200 bg-stone-50 p-3 transition hover:border-ink hover:bg-white">
                    <p class="text-xs font-semibold text-stone-600">{{ $item['label'] }}</p>
                    <p class="mt-1 text-xl font-extrabold text-stone-900">{{ number_format($item['count']) }}</p>
                </a>
            @endforeach
        </div>
    </section>

    {{-- 5 Order Terbaru --}}
    <section class="mt-6 rounded-2xl border border-stone-200 bg-white p-5 shadow-2xs">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-sm font-extrabold text-stone-900">5 Pesanan Terbaru</h2>
            <a href="{{ route('admin.orders.index') }}" class="inline-flex min-h-11 items-center text-xs font-bold text-magenta hover:underline">Lihat Daftar &rarr;</a>
        </div>

        @if ($latestOrders->isEmpty())
            <p class="py-6 text-center text-sm text-stone-500">Belum ada pesanan yang masuk.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-stone-200 text-xs font-bold text-stone-600">
                            <th class="py-2.5 pr-4">No. Order</th>
                            <th class="py-2.5 pr-4">Pelanggan</th>
                            <th class="py-2.5 pr-4">Tanggal</th>
                            <th class="py-2.5 pr-4">Total</th>
                            <th class="py-2.5 pr-4">Status</th>
                            <th class="py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($latestOrders as $order)
                            <tr>
                                <td class="py-3 pr-4 font-bold text-ink">{{ $order->order_number }}</td>
                                <td class="py-3 pr-4 text-xs">
                                    <p class="font-semibold text-stone-900">{{ $order->recipient_name }}</p>
                                    <p class="text-stone-500">{{ $order->items_count }} item</p>
                                </td>
                                <td class="py-3 pr-4 text-xs text-stone-600">
                                    {{ $order->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                                </td>
                                <td class="py-3 pr-4 font-bold text-ink">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td>
                                <td class="py-3 pr-4">
                                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $order->statusBadgeClass() }}">
                                        {{ $order->statusLabel() }}
                                    </span>
                                </td>
                                <td class="py-3 text-right">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="inline-flex min-h-11 items-center rounded-lg border border-stone-400 px-3 text-xs font-bold text-stone-700 hover:bg-stone-50">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
