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
                                    <div class="min-w-0">
                                        <p class="break-all font-semibold text-ink">File Privat: {{ $item->design_file_name }}</p>
                                        @if ($item->pdfPageSummary())
                                            <p class="mt-0.5 text-stone-700">{{ $item->pdfPageSummary() }}</p>
                                        @endif
                                        @if ($item->pdfPagesMismatch())
                                            <p class="mt-0.5 font-semibold text-magenta-deep">Jumlah lembar bukan kelipatan jumlah halaman. Baca catatan pelanggan sebelum cetak.</p>
                                        @endif
                                    </div>
                                    <a href="{{ route('admin.orders.items.download', [$order, $item]) }}" class="inline-flex min-h-11 items-center rounded-lg bg-ink px-3 font-bold text-white hover:bg-ink-deep">
                                        Unduh File Desain
                                    </a>
                                @elseif ($item->isMissingDesignFile())
                                    <span class="font-semibold text-magenta-deep">Belum ada file desain diunggah customer</span>
                                @else
                                    <span class="font-semibold text-stone-700">Tidak perlu file desain</span>
                                @endif
                            </div>

                            {{-- Konfirmasi sebelum cetak --}}
                            @if ($item->hasDesignFile() && $item->needsDesignFile())
                                <div class="mt-2 rounded-xl border px-3.5 py-3 text-sm {{ $item->isFileApproved() ? 'border-stone-300 bg-white' : 'border-magenta bg-magenta-tint' }}">
                                    @if ($item->isFileApproved())
                                        <p class="font-bold text-ink">File sudah dicek, siap cetak</p>
                                        <p class="mt-0.5 text-xs text-stone-600">Dicek {{ $item->file_reviewed_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</p>
                                    @else
                                        <p class="font-bold text-magenta-deep">
                                            {{ $item->needsFileRevision() ? 'Menunggu revisi dari pelanggan' : 'File belum dicek' }}
                                        </p>
                                        @if ($item->needsFileRevision() && $item->file_review_note)
                                            <p class="mt-0.5 text-xs text-stone-700">Catatan revisi: {{ $item->file_review_note }}</p>
                                        @else
                                            <p class="mt-0.5 text-xs text-stone-700">Buka filenya, cek ukuran, warna, dan jumlah sesuai pesanan sebelum dicetak.</p>
                                        @endif
                                    @endif

                                    @unless ($item->isFileApproved() || $item->needsFileRevision())
                                        <div x-data="{ revisi: {{ $errors->has('catatan') && old('item_id') == $item->id ? 'true' : 'false' }} }" class="mt-3 space-y-2">
                                            <div class="flex flex-wrap gap-2">
                                                <form method="POST" action="{{ route('admin.orders.items.review', [$order, $item]) }}">
                                                    @csrf
                                                    <input type="hidden" name="keputusan" value="ok">
                                                    <button type="submit" class="inline-flex h-11 items-center rounded-lg bg-ink px-4 text-sm font-bold text-white hover:bg-ink-deep cursor-pointer">File OK, siap cetak</button>
                                                </form>
                                                <button type="button" x-on:click="revisi = ! revisi" x-bind:aria-expanded="revisi" aria-controls="revisi-{{ $item->id }}" class="inline-flex h-11 items-center rounded-lg border border-ink bg-white px-4 text-sm font-bold text-ink hover:bg-ink hover:text-white cursor-pointer">Minta revisi</button>
                                            </div>
                                            <form id="revisi-{{ $item->id }}" x-show="revisi" x-cloak method="POST" action="{{ route('admin.orders.items.review', [$order, $item]) }}" class="space-y-2">
                                                @csrf
                                                <input type="hidden" name="keputusan" value="revisi">
                                                <input type="hidden" name="item_id" value="{{ $item->id }}">
                                                <label for="catatan-{{ $item->id }}" class="block text-xs font-bold text-stone-800">Apa yang perlu diperbaiki?</label>
                                                <textarea id="catatan-{{ $item->id }}" name="catatan" rows="2" maxlength="500" required placeholder="Contoh: ukuran file 2 x 1 m, pesanan 3 x 1 m. Kirim ulang dengan ukuran yang benar." class="w-full rounded-lg border border-stone-500 bg-white px-3 py-2 text-sm">{{ old('item_id') == $item->id ? old('catatan') : '' }}</textarea>
                                                @if (old('item_id') == $item->id)
                                                    @error('catatan')
                                                        <p class="text-xs font-semibold text-magenta-deep">{{ $message }}</p>
                                                    @enderror
                                                @endif
                                                <button type="submit" class="inline-flex h-11 items-center rounded-lg bg-magenta-deep px-4 text-sm font-bold text-white hover:bg-ink cursor-pointer">Kirim catatan revisi</button>
                                            </form>
                                        </div>
                                    @endunless
                                </div>
                            @endif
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
                        @unless ($order->isReadyToPrint())
                            <p class="mt-1 text-xs font-semibold text-magenta-deep">Diproses dan Siap diambil baru bisa dipilih setelah semua file dicek.</p>
                        @endunless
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
                            <dd class="font-semibold text-stone-800">{{ $order->paid_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</dd>
                        </div>
                    @endif
                    @if ($order->receipt_sent_at)
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-stone-500">Receipt Terkirim</dt>
                            <dd class="font-semibold text-ink">{{ $order->receipt_sent_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</dd>
                        </div>
                    @endif
                </dl>

                @php
                    $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
                    $canTakeDp = ! $order->isDownPaymentSettled();
                @endphp

                <dl class="mt-4 space-y-2 border-t border-stone-100 pt-3 text-sm">
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-stone-600">Cara bayar dipilih</dt>
                        <dd class="font-bold text-ink">{{ $order->paymentMethodLabel() }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-stone-600">Total</dt>
                        <dd class="tabular font-bold text-ink">{{ $rupiah((int) $order->total_amount) }}</dd>
                    </div>
                    @if ($order->requiresDownPayment())
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-stone-600">DP {{ \App\Models\Order::DOWN_PAYMENT_PERCENT }}% (produk mitra)</dt>
                            <dd class="tabular font-bold text-ink">{{ $rupiah((int) $order->down_payment_amount) }}</dd>
                        </div>
                    @endif
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-stone-600">Sudah dibayar</dt>
                        <dd class="tabular font-bold text-ink">{{ $rupiah((int) $order->amount_paid) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-stone-600">Sisa</dt>
                        <dd class="tabular font-extrabold {{ $order->remainingAmount() > 0 ? 'text-magenta-deep' : 'text-ink' }}">{{ $rupiah($order->remainingAmount()) }}</dd>
                    </div>
                </dl>

                @if ($order->remainingAmount() > 0 && $order->status !== \App\Models\Order::STATUS_CANCELLED)
                    <div class="mt-4 space-y-2 border-t border-stone-100 pt-3">
                        <p class="text-sm font-bold text-stone-900">Terima pembayaran tunai</p>
                        <p class="text-xs text-stone-600">Tekan setelah uangnya diterima di toko. Nama kamu tercatat sebagai penerima.</p>
                        @error('jenis')
                            <p class="text-sm font-semibold text-magenta-deep">{{ $message }}</p>
                        @enderror
                        @if ($canTakeDp)
                            <form method="POST" action="{{ route('admin.orders.cash', $order) }}" onsubmit="return confirm('Terima DP tunai {{ $rupiah($order->nextPaymentAmount()) }} untuk {{ $order->order_number }}?')">
                                @csrf
                                <input type="hidden" name="jenis" value="dp">
                                <button type="submit" class="inline-flex h-11 w-full items-center justify-center rounded-lg bg-ink px-4 text-sm font-bold text-white hover:bg-ink-deep cursor-pointer">
                                    Terima DP <span class="tabular ml-1">{{ $rupiah($order->nextPaymentAmount()) }}</span>
                                </button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('admin.orders.cash', $order) }}" onsubmit="return confirm('Terima pembayaran tunai {{ $rupiah($order->remainingAmount()) }} sampai lunas untuk {{ $order->order_number }}?')">
                            @csrf
                            <input type="hidden" name="jenis" value="lunas">
                            <button type="submit" class="inline-flex h-11 w-full items-center justify-center rounded-lg px-4 text-sm font-bold cursor-pointer {{ $canTakeDp ? 'border border-ink bg-white text-ink hover:bg-ink hover:text-white' : 'bg-ink text-white hover:bg-ink-deep' }}">
                                Terima {{ (int) $order->amount_paid > 0 ? 'pelunasan' : 'lunas' }} <span class="tabular ml-1">{{ $rupiah($order->remainingAmount()) }}</span>
                            </button>
                        </form>
                    </div>
                @endif

                @if ($order->payments->isNotEmpty())
                    <div class="mt-4 border-t border-stone-100 pt-3">
                        <p class="text-xs font-bold text-stone-600">Riwayat pembayaran</p>
                        <ul class="mt-2 space-y-1.5 text-xs">
                            @foreach ($order->payments as $payment)
                                <li class="rounded-lg border border-stone-200 bg-stone-50 px-2.5 py-2">
                                    <div class="flex items-center justify-between gap-2 font-bold text-stone-800">
                                        <span>{{ $payment->purposeLabel() }}, {{ $payment->paymentTypeLabel() }}</span>
                                        <span class="tabular">Rp {{ number_format($payment->gross_amount, 0, ',', '.') }}</span>
                                    </div>
                                    <p class="mt-0.5 text-stone-600">
                                        {{ $payment->status === \App\Models\Order::PAYMENT_PAID ? 'Diterima' : $payment->statusLabel() }}
                                        @if ($payment->paid_at)
                                            &bull; {{ $payment->paid_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                                        @endif
                                        @if ($payment->receiver)
                                            &bull; diterima {{ $payment->receiver->name }}
                                        @elseif ($payment->method !== 'cash')
                                            &bull; ID {{ $payment->provider_transaction_id ?: '-' }}
                                        @endif
                                    </p>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-2xs">
                <h2 class="text-sm font-extrabold text-stone-900">Data pelanggan dan pengambilan</h2>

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
                        <dt class="text-stone-500">Pengambilan</dt>
                        <dd class="font-bold text-stone-900">{{ $order->isPickup() ? 'Ambil di toko' : 'Kirim ke Alamat' }}</dd>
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
                        class="mt-4 flex w-full items-center justify-center rounded-xl border border-ink bg-white min-h-11 px-4 text-sm font-bold text-ink hover:bg-ink hover:text-white"
                    >
                        Hubungi pelanggan lewat WhatsApp
                    </a>
                @endif
            </div>
        </aside>
    </div>
@endsection
