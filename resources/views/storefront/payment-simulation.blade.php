@extends('layouts.storefront')

@section('title', 'Simulasi pembayaran ' . $order->order_number . ' - ' . ($siteSettings['site_name'] ?? 'Cipta Jaya Printing'))

@php
    $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
    $results = [
        \App\Services\SimulatedPaymentService::RESULT_PAID => ['Bayar berhasil', 'bg-ink text-white hover:bg-ink-deep'],
        \App\Services\SimulatedPaymentService::RESULT_FAILED => ['Pembayaran gagal', 'border border-ink bg-white text-ink hover:bg-ink hover:text-white'],
        \App\Services\SimulatedPaymentService::RESULT_EXPIRED => ['Tagihan kedaluwarsa', 'border border-ink bg-white text-ink hover:bg-ink hover:text-white'],
    ];
@endphp

@section('content')
    <div class="mx-auto max-w-xl px-4 pb-20 pt-8 lg:pb-12">
        <p role="note" class="rounded-xl border border-magenta bg-magenta-tint p-4 text-sm font-semibold text-magenta-deep">
            Ini halaman simulasi untuk demo. Tidak ada uang yang ditarik. Di web yang sudah online, halaman ini diganti halaman bayar Xendit.
        </p>

        <section aria-labelledby="sim-heading" class="mt-5 rounded-2xl border border-stone-200 bg-white p-5 sm:p-6">
            <h1 id="sim-heading" class="text-xl font-extrabold text-stone-900">Simulasi pembayaran</h1>

            <dl class="mt-4 space-y-2 text-sm">
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-stone-600">Pesanan</dt>
                    <dd class="font-bold text-ink">{{ $order->order_number }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-stone-600">Tagihan</dt>
                    <dd class="font-bold text-ink">{{ $isDownPayment ? 'DP '.\App\Models\Order::DOWN_PAYMENT_PERCENT.'%' : ((int) $order->amount_paid > 0 ? 'Pelunasan' : 'Lunas') }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3 border-t border-stone-100 pt-2">
                    <dt class="font-extrabold text-stone-900">Jumlah</dt>
                    <dd class="tabular text-2xl font-extrabold text-ink">{{ $rupiah($amount) }}</dd>
                </div>
            </dl>

            <p class="mt-5 text-sm text-stone-700">Pilih hasil pembayaran yang mau dicoba:</p>

            <div class="mt-3 grid gap-2 sm:grid-cols-3">
                @foreach ($results as $value => [$label, $classes])
                    <form method="POST" action="{{ route('payment-simulation.complete', $order) }}" x-data="{ loading: false }" x-on:submit="loading = true" x-on:pageshow.window="loading = false">
                        @csrf
                        <input type="hidden" name="hasil" value="{{ $value }}">
                        <button type="submit" x-bind:disabled="loading" x-bind:aria-busy="loading" class="inline-flex h-11 w-full items-center justify-center rounded-lg px-3 text-sm font-bold disabled:opacity-70 cursor-pointer {{ $classes }}">
                            <span x-show="! loading">{{ $label }}</span>
                            <span x-show="loading" x-cloak>Memproses...</span>
                        </button>
                    </form>
                @endforeach
            </div>

            <a href="{{ route('orders.show', $order) }}" class="mt-4 inline-flex min-h-11 items-center text-sm font-bold text-ink hover:underline">
                Kembali ke pesanan tanpa memilih
            </a>
        </section>
    </div>
@endsection
