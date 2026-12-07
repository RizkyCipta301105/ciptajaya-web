@extends('layouts.admin')

@section('title', 'Detail Pesanan ' . $order->order_number)
@section('header', 'Detail Pesanan ' . $order->order_number)

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.orders.index') }}" class="inline-flex min-h-11 items-center text-xs font-bold text-ink hover:underline">&larr; Kembali ke Daftar Pesanan</a>
    </div>

    <div class="grid gap-6 lg:grid-cols-12">
        {{-- Left Column: Items + Private Design File Download --}}
        <div class="space-y-4 lg:col-span-8">
            <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-2xs">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-stone-100 pb-4">
                    <div>
                        <p class="text-xs text-stone-500">Nomor Order</p>
                        <h2 class="text-lg font-extrabold text-stone-900">{{ $order->order_number }}</h2>
                    </div>
                    <span class="rounded-full border px-3 py-1 text-xs font-extrabold {{ $order->statusBadgeClass() }}">
                        {{ $order->statusLabel() }}
                    </span>
                </div>

                <div class="mt-4 divide-y divide-stone-100">
                    @foreach ($order->items as $item)
                        <div class="py-4 first:pt-0 last:pb-0">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <p class="text-sm font-extrabold text-stone-900">{{ $item->product_name }}</p>
                                    <p class="text-xs text-stone-500">SKU: {{ $item->product_sku }} @if ($item->variant_name) &bull; {{ $item->variant_name }} @endif</p>
                                    <p class="mt-1 text-xs text-stone-700">
                                        @if ($item->pricing_type === 'meteran')
                                            Ukuran: {{ number_format($item->length, 2) }}m &times; {{ number_format($item->width, 2) }}m ({{ number_format($item->area, 2) }} m&sup2;/pcs) &bull;
                                        @endif
                                        Qty: <strong>{{ $item->qty }} {{ $item->pricing_type === 'meteran' ? 'pcs' : $item->unit_label }}</strong>
                                        &bull; Satuan: Rp {{ number_format($item->unit_price, 0, ',', '.') }}
                                    </p>
                                    @if (! empty($item->finishing_snapshot))
                                        <p class="mt-1 text-xs text-stone-500">
                                            Finishing: {{ collect($item->finishing_snapshot)->map(fn ($f) => "{$f['group']}: {$f['name']}")->join(' • ') }}
                                        </p>
                                    @endif
                                    @if ($item->notes)
                                        <p class="mt-1 text-xs italic text-stone-600">Catatan: "{{ $item->notes }}"</p>
                                    @endif
                                </div>
                                <p class="font-extrabold text-ink">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</p>
                            </div>

                            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-xs">
                                @if ($item->hasDesignFile())
                                    <span class="font-semibold text-ink">File Privat: {{ $item->design_file_name }}</span>
                                    <a href="{{ route('admin.orders.items.download', [$order, $item]) }}" class="inline-flex min-h-11 items-center rounded-lg bg-ink px-3 font-bold text-white hover:bg-ink-deep">
                                        Unduh File Desain
                                    </a>
                                @else
                                    <span class="font-semibold text-magenta-deep">Belum ada file desain diunggah customer</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Right Column: Status Update, Customer Info & WhatsApp --}}
        <aside class="space-y-4 lg:col-span-4">
            <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-2xs">
                <h2 class="text-sm font-extrabold text-stone-900">Ubah Status Pesanan</h2>

                <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="mt-3 space-y-3">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label for="order-status" class="block text-xs font-semibold text-stone-600">Status Saat Ini</label>
                        <select id="order-status" name="status" class="mt-1 w-full h-11 rounded-lg border border-stone-400 px-3 text-sm font-semibold">
                            @foreach ($statusLabels as $key => $label)
                                <option value="{{ $key }}" @selected($order->status === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <button type="submit" class="w-full inline-flex min-h-11 items-center justify-center rounded-xl bg-ink px-4 text-xs font-bold text-white hover:bg-ink-deep cursor-pointer">
                        Simpan Status
                    </button>
                </form>
            </div>

            <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-2xs">
                <h2 class="text-sm font-extrabold text-stone-900">Informasi Pembayaran</h2>

                <dl class="mt-3 space-y-2 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-stone-500">Status Pembayaran</dt>
                        <dd>
                            <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $order->paymentStatusBadgeClass() }}">
                                {{ $order->paymentStatusLabel() }}
                            </span>
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-stone-500">Metode Bayar</dt>
                        <dd class="font-bold text-stone-900">{{ $order->paymentTypeLabel() }}</dd>
                    </div>
                    @if ($order->paid_at)
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-stone-500">Waktu Bayar</dt>
                            <dd class="font-semibold text-stone-800">{{ $order->paid_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</dd>
                        </div>
                    @endif
                    @if ($order->receipt_sent_at)
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-stone-500">Receipt Terkirim</dt>
                            <dd class="font-semibold text-ink">{{ $order->receipt_sent_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</dd>
                        </div>
                    @endif
                </dl>

                @if ($order->payments->isNotEmpty())
                    <div class="mt-4 border-t border-stone-100 pt-3">
                        <p class="text-xs font-bold text-stone-600">Riwayat Log Xendit</p>
                        <ul class="mt-2 space-y-1.5 text-xs">
                            @foreach ($order->payments as $payment)
                                <li class="rounded-lg border border-stone-200 bg-stone-50 px-2.5 py-2">
                                    <div class="flex items-center justify-between font-bold text-stone-800">
                                        <span>{{ $payment->paymentTypeLabel() }}</span>
                                        <span>{{ $payment->statusLabel() }}</span>
                                    </div>
                                    <p class="mt-0.5 text-stone-500">
                                        ID: {{ $payment->provider_transaction_id ?: '-' }} &bull; Rp {{ number_format($payment->gross_amount, 0, ',', '.') }}
                                    </p>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-2xs">
                <h2 class="text-sm font-extrabold text-stone-900">Data Customer &amp; Pengiriman</h2>

                <dl class="mt-3 space-y-2.5 text-xs">
                    <div>
                        <dt class="text-stone-500">Akun Customer</dt>
                        <dd class="font-bold text-stone-900">{{ $order->user?->name }} ({{ $order->user?->email }})</dd>
                    </div>
                    <div>
                        <dt class="text-stone-500">Penerima &amp; Telepon</dt>
                        <dd class="font-bold text-stone-900">{{ $order->recipient_name }} &bull; {{ $order->recipient_phone }}</dd>
                    </div>
                    <div>
                        <dt class="text-stone-500">Metode Pengiriman</dt>
                        <dd class="font-bold text-stone-900">{{ $order->isPickup() ? 'Ambil di Cabang' : 'Kirim ke Alamat' }}</dd>
                        <dd class="mt-0.5 text-stone-600">{{ $order->isPickup() ? $order->branch_snapshot : $order->shipping_address }}</dd>
                    </div>
                    @if ($order->customer_notes)
                        <div>
                            <dt class="text-stone-500">Catatan Customer</dt>
                            <dd class="text-stone-700">{{ $order->customer_notes }}</dd>
                        </div>
                    @endif
                    <div class="border-t border-stone-100 pt-2.5">
                        <dt class="text-stone-500">Total Tagihan</dt>
                        <dd class="text-lg font-extrabold text-ink">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</dd>
                    </div>
                </dl>

                @if ($whatsappUrl)
                    <a
                        href="{{ $whatsappUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="mt-4 flex w-full items-center justify-center rounded-xl bg-whatsapp min-h-11 px-4 text-xs font-bold text-white shadow-xs hover:brightness-95"
                    >
                        Hubungi via WhatsApp
                    </a>
                @endif
            </div>
        </aside>
    </div>
@endsection
