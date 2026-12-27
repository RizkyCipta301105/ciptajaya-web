@extends('layouts.admin')

@section('title', 'Detail Pesanan ' . $order->order_number)
@section('header', 'Detail Pesanan ' . $order->order_number)

@php
    $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
    $canTakeDp = ! $order->isDownPaymentSettled();
@endphp

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.orders.index') }}" class="inline-flex min-h-11 items-center text-xs font-bold text-ink underline underline-offset-4 hover:text-magenta">
            Kembali ke daftar pesanan
        </a>

        @if ($order->status !== \App\Models\Order::STATUS_CANCELLED)
            <div class="flex flex-wrap gap-2">
                <a
                    href="{{ route('admin.orders.receipt', ['order' => $order, 'inline' => 1]) }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex h-11 items-center rounded-lg border border-ink bg-white px-4 text-xs font-bold text-ink hover:bg-ink hover:text-white"
                >
                    Cetak nota (PDF)<span class="sr-only"> (tab baru)</span>
                </a>
                <a
                    href="{{ route('admin.orders.receipt', $order) }}"
                    class="inline-flex h-11 items-center rounded-lg border border-stone-400 bg-white px-4 text-xs font-bold text-stone-700 hover:border-ink hover:text-ink"
                >
                    Unduh nota
                </a>
            </div>
        @endif
    </div>

    <div class="grid items-start gap-6 lg:grid-cols-12">
        {{-- Kolom kiri: Item pesanan & cek file desain --}}
        <div class="space-y-4 lg:col-span-8">
            <section aria-labelledby="detail-order-heading" class="rounded-lg border border-stone-300 bg-white p-5">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b-2 border-ink pb-4">
                    <div>
                        <p class="text-xs font-semibold text-stone-600">Nomor pesanan</p>
                        <h2 id="detail-order-heading" class="text-xl font-black text-ink">{{ $order->order_number }}</h2>
                        <p class="mt-0.5 text-xs text-stone-600">Dibuat {{ $order->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</p>
                    </div>
                    <span class="inline-flex rounded-full border px-3 py-1 text-xs font-extrabold {{ $order->statusBadgeClass() }}">
                        {{ $order->statusLabel() }}
                    </span>
                </div>

                <div class="mt-4 divide-y divide-dashed divide-stone-300">
                    @foreach ($order->items as $item)
                        <div class="py-4 first:pt-0 last:pb-0">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-sm font-extrabold text-ink">{{ $item->product_name }}</p>
                                    <p class="text-xs text-stone-600">
                                        SKU: {{ $item->product_sku }}@if ($item->variant_name), {{ $item->variant_name }}@endif
                                    </p>
                                    <p class="mt-1 text-xs text-stone-700">
                                        @if ($item->pricing_type === 'meteran')
                                            Ukuran: {{ number_format($item->length, 2) }} m &times; {{ number_format($item->width, 2) }} m ({{ number_format($item->area, 2) }} m&sup2;/pcs),
                                        @endif
                                        Jumlah: <strong class="tabular">{{ $item->qty }} {{ $item->pricing_type === 'meteran' ? 'pcs' : $item->unit_label }}</strong>,
                                        Satuan: <span class="tabular">{{ $rupiah((int) $item->unit_price) }}</span>
                                    </p>
                                    @if (! empty($item->finishing_snapshot))
                                        <p class="mt-1 text-xs text-stone-600">
                                            Finishing: {{ collect($item->finishing_snapshot)->map(fn ($f) => "{$f['group']}: {$f['name']}")->join(', ') }}
                                        </p>
                                    @endif
                                    @if ($item->notes)
                                        <p class="mt-1 text-xs italic text-stone-700">Catatan: "{{ $item->notes }}"</p>
                                    @endif
                                </div>
                                <p class="tabular font-extrabold text-ink">{{ $rupiah((int) $item->subtotal) }}</p>
                            </div>

                            <div class="mt-3 flex flex-col gap-3 rounded-lg border border-stone-300 bg-paper/70 px-3.5 py-3 text-xs sm:flex-row sm:items-center sm:justify-between">
                                @if ($item->hasDesignFile())
                                    <div class="flex min-w-0 items-center gap-3">
                                        @if ($item->isImageDesignFile())
                                            <a
                                                href="{{ route('admin.orders.items.preview', [$order, $item]) }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="shrink-0 overflow-hidden rounded-md border border-stone-300 bg-white"
                                            >
                                                <img
                                                    src="{{ route('admin.orders.items.preview', [$order, $item]) }}"
                                                    alt="Pratinjau {{ $item->design_file_name }}"
                                                    width="56"
                                                    height="56"
                                                    loading="lazy"
                                                    class="h-14 w-14 object-cover"
                                                >
                                            </a>
                                        @endif
                                        <div class="min-w-0">
                                            <p class="break-all font-bold text-ink">File privat: {{ $item->design_file_name }}</p>
                                            @if ($item->pdfPageSummary())
                                                <p class="mt-0.5 text-stone-700">{{ $item->pdfPageSummary() }}</p>
                                            @endif
                                            @if ($item->pdfPagesMismatch())
                                                <p class="mt-0.5 font-semibold text-magenta-deep">Jumlah lembar bukan kelipatan jumlah halaman. Baca catatan pelanggan sebelum cetak.</p>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="flex shrink-0 flex-wrap gap-2">
                                        @if ($item->isPreviewableDesignFile())
                                            <a
                                                href="{{ route('admin.orders.items.preview', [$order, $item]) }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="inline-flex h-11 items-center rounded-lg border border-ink bg-white px-3 font-bold text-ink hover:bg-ink hover:text-white"
                                            >
                                                Pratinjau file<span class="sr-only"> {{ $item->design_file_name }} (tab baru)</span>
                                            </a>
                                        @endif
                                        <a href="{{ route('admin.orders.items.download', [$order, $item]) }}" class="inline-flex h-11 items-center rounded-lg bg-ink px-3 font-bold text-white hover:bg-ink-deep">
                                            Unduh file desain
                                        </a>
                                    </div>
                                @elseif ($item->isFileApprovedViaWhatsapp())
                                    <span class="font-semibold text-ink">File diterima via WhatsApp (tidak diunggah ke web)</span>
                                @elseif ($item->isDesignFilePruned())
                                    <span class="font-semibold text-stone-700">File desain ({{ $item->design_file_name }}) sudah dibersihkan otomatis.</span>
                                @elseif ($item->isMissingDesignFile())
                                    <span class="font-semibold text-magenta-deep">Belum ada file desain diunggah pelanggan</span>
                                @else
                                    <span class="font-semibold text-stone-700">Tidak perlu file desain</span>
                                @endif
                            </div>

                            {{-- Konfirmasi sebelum cetak --}}
                            @if ($item->needsDesignFile())
                                <div class="mt-2.5 rounded-lg border px-3.5 py-3 text-sm {{ $item->isFileApproved() ? 'border-stone-300 bg-white' : 'border-magenta bg-magenta-tint' }}">
                                    @if ($item->isFileApproved())
                                        <p class="font-bold text-ink">
                                            {{ $item->isFileApprovedViaWhatsapp() ? 'File diterima via WhatsApp, siap cetak' : 'File sudah dicek, siap cetak' }}
                                        </p>
                                        <p class="mt-0.5 text-xs text-stone-600">Dicek {{ $item->file_reviewed_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</p>
                                    @elseif ($item->hasDesignFile())
                                        <p class="font-bold text-magenta-deep">
                                            {{ $item->needsFileRevision() ? 'Menunggu revisi dari pelanggan' : 'File belum dicek' }}
                                        </p>
                                        @if ($item->needsFileRevision() && $item->file_review_note)
                                            <p class="mt-0.5 text-xs text-stone-700">Catatan revisi: {{ $item->file_review_note }}</p>
                                        @else
                                            <p class="mt-0.5 text-xs text-stone-700">Buka filenya, cek ukuran, warna, dan jumlah sesuai pesanan sebelum dicetak.</p>
                                        @endif

                                        @unless ($item->needsFileRevision())
                                            <div x-data="{ revisi: {{ $errors->has('catatan') && old('item_id') == $item->id ? 'true' : 'false' }} }" class="mt-3 space-y-2">
                                                <div class="flex flex-wrap gap-2">
                                                    <form method="POST" action="{{ route('admin.orders.items.review', [$order, $item]) }}" x-data="{ loading: false }" x-on:submit="loading = true" x-on:pageshow.window="loading = false">
                                                        @csrf
                                                        <input type="hidden" name="keputusan" value="ok">
                                                        <button type="submit" x-bind:disabled="loading" x-bind:aria-busy="loading" class="inline-flex h-11 items-center rounded-lg bg-ink px-4 text-sm font-bold text-white hover:bg-ink-deep disabled:opacity-70 cursor-pointer">
                                                            <span x-show="! loading">File OK, siap cetak</span>
                                                            <span x-show="loading" x-cloak>Menyimpan...</span>
                                                        </button>
                                                    </form>
                                                    <button type="button" x-on:click="revisi = ! revisi" x-bind:aria-expanded="revisi" aria-controls="revisi-{{ $item->id }}" class="inline-flex h-11 items-center rounded-lg border border-ink bg-white px-4 text-sm font-bold text-ink hover:bg-ink hover:text-white cursor-pointer">Minta revisi</button>
                                                </div>
                                                <form id="revisi-{{ $item->id }}" x-show="revisi" x-cloak method="POST" action="{{ route('admin.orders.items.review', [$order, $item]) }}" x-data="{ loading: false }" x-on:submit="loading = true" x-on:pageshow.window="loading = false" class="space-y-2">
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
                                                    <button type="submit" x-bind:disabled="loading" x-bind:aria-busy="loading" class="inline-flex h-11 items-center rounded-lg bg-magenta-deep px-4 text-sm font-bold text-white hover:bg-ink disabled:opacity-70 cursor-pointer">
                                                        <span x-show="! loading">Kirim catatan revisi</span>
                                                        <span x-show="loading" x-cloak>Mengirim...</span>
                                                    </button>
                                                </form>
                                            </div>
                                        @endunless
                                    @else
                                        <p class="font-bold text-magenta-deep">File belum diunggah di web</p>
                                        <p class="mt-0.5 text-xs text-stone-700">Kalau pelanggan sudah mengirim file lewat WhatsApp dan sudah kamu cek ukuran, warna, dan jumlahnya, konfirmasi di bawah.</p>
                                        <form method="POST" action="{{ route('admin.orders.items.review', [$order, $item]) }}" x-data="{ loading: false }" x-on:submit="loading = true" x-on:pageshow.window="loading = false" class="mt-3">
                                            @csrf
                                            <input type="hidden" name="keputusan" value="whatsapp">
                                            <button type="submit" x-bind:disabled="loading" x-bind:aria-busy="loading" class="inline-flex h-11 items-center rounded-lg bg-ink px-4 text-sm font-bold text-white hover:bg-ink-deep disabled:opacity-70 cursor-pointer">
                                                <span x-show="! loading">File diterima via WhatsApp</span>
                                                <span x-show="loading" x-cloak>Menyimpan...</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        {{-- Kolom kanan: Status, Pembayaran & Data Pelanggan --}}
        <aside class="space-y-4 lg:col-span-4">
            <section aria-labelledby="ubah-status-heading" class="rounded-lg border border-stone-300 bg-white p-5">
                <h2 id="ubah-status-heading" class="border-b-2 border-ink pb-2.5 text-sm font-black text-ink">Ubah status pesanan</h2>

                <form method="POST" action="{{ route('admin.orders.status', $order) }}" x-data="{ loading: false }" x-on:submit="loading = true" x-on:pageshow.window="loading = false" class="mt-3 space-y-3">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label for="order-status" class="block text-xs font-bold text-stone-700">Status saat ini</label>
                        <select id="order-status" name="status" class="mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-sm font-semibold">
                            @foreach ($statusLabels as $key => $label)
                                <option value="{{ $key }}" @selected($order->status === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @unless ($order->isReadyToPrint())
                            <p class="mt-1.5 text-xs font-semibold text-magenta-deep">Diproses dan Siap diambil baru bisa dipilih setelah semua file dicek.</p>
                        @endunless
                    </div>

                    <button type="submit" x-bind:disabled="loading" x-bind:aria-busy="loading" class="inline-flex h-11 w-full items-center justify-center rounded-lg bg-ink px-4 text-sm font-bold text-white hover:bg-ink-deep disabled:opacity-70 cursor-pointer">
                        <span x-show="! loading">Simpan status</span>
                        <span x-show="loading" x-cloak>Menyimpan...</span>
                    </button>
                </form>
            </section>

            <section aria-labelledby="info-bayar-heading" class="rounded-lg border border-stone-300 bg-white p-5">
                <h2 id="info-bayar-heading" class="border-b-2 border-ink pb-2.5 text-sm font-black text-ink">Informasi Pembayaran</h2>

                <dl class="mt-3 space-y-2 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-stone-600">Status pembayaran</dt>
                        <dd>
                            <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $order->paymentStatusBadgeClass() }}">
                                {{ $order->paymentStatusLabel() }}
                            </span>
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-stone-600">Metode bayar</dt>
                        <dd class="font-bold text-ink">{{ $order->paymentTypeLabel() }}</dd>
                    </div>
                    @if ($order->paid_at)
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-stone-600">Waktu bayar</dt>
                            <dd class="font-semibold text-stone-800">{{ $order->paid_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</dd>
                        </div>
                    @endif
                    @if ($order->receipt_sent_at)
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-stone-600">Receipt terkirim</dt>
                            <dd class="font-semibold text-ink">{{ $order->receipt_sent_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</dd>
                        </div>
                    @endif
                </dl>

                <dl class="mt-4 space-y-2 border-t border-dashed border-stone-300 pt-3 text-sm">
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
                    <div class="flex items-center justify-between gap-2 border-t border-stone-200 pt-2">
                        <dt class="font-bold text-ink">Sisa</dt>
                        <dd class="tabular text-base font-black {{ $order->remainingAmount() > 0 ? 'text-magenta-deep' : 'text-ink' }}">{{ $rupiah($order->remainingAmount()) }}</dd>
                    </div>
                </dl>

                @if ($order->remainingAmount() > 0 && $order->status !== \App\Models\Order::STATUS_CANCELLED)
                    <div class="mt-4 space-y-2 border-t border-stone-200 pt-3">
                        <p class="text-sm font-bold text-ink">Terima pembayaran tunai</p>
                        <p class="text-xs text-stone-600">Tekan setelah uangnya diterima di toko. Nama kamu tercatat sebagai penerima.</p>
                        @error('jenis')
                            <p class="text-sm font-semibold text-magenta-deep">{{ $message }}</p>
                        @enderror
                        @if ($canTakeDp)
                            <form
                                method="POST"
                                action="{{ route('admin.orders.cash', $order) }}"
                                data-confirm="Catat DP tunai {{ $rupiah($order->nextPaymentAmount()) }} untuk pesanan {{ $order->order_number }}?"
                                data-confirm-title="Konfirmasi DP tunai"
                                data-confirm-button="Ya, terima DP"
                                x-data="{ loading: false }"
                                x-on:submit="loading = true"
                                x-on:pageshow.window="loading = false"
                            >
                                @csrf
                                <input type="hidden" name="jenis" value="dp">
                                <button type="submit" x-bind:disabled="loading" x-bind:aria-busy="loading" class="inline-flex h-11 w-full items-center justify-center rounded-lg bg-ink px-4 text-sm font-bold text-white hover:bg-ink-deep disabled:opacity-70 cursor-pointer">
                                    <span x-show="! loading">Terima DP <span class="tabular ml-1">{{ $rupiah($order->nextPaymentAmount()) }}</span></span>
                                    <span x-show="loading" x-cloak>Menyimpan...</span>
                                </button>
                            </form>
                        @endif
                        <form
                            method="POST"
                            action="{{ route('admin.orders.cash', $order) }}"
                            data-confirm="Catat pembayaran tunai {{ $rupiah($order->remainingAmount()) }} sampai lunas untuk pesanan {{ $order->order_number }}?"
                            data-confirm-title="Konfirmasi pelunasan tunai"
                            data-confirm-button="Ya, terima pembayaran"
                            x-data="{ loading: false }"
                            x-on:submit="loading = true"
                            x-on:pageshow.window="loading = false"
                        >
                            @csrf
                            <input type="hidden" name="jenis" value="lunas">
                            <button type="submit" x-bind:disabled="loading" x-bind:aria-busy="loading" class="inline-flex h-11 w-full items-center justify-center rounded-lg px-4 text-sm font-bold disabled:opacity-70 cursor-pointer {{ $canTakeDp ? 'border border-ink bg-white text-ink hover:bg-ink hover:text-white' : 'bg-ink text-white hover:bg-ink-deep' }}">
                                <span x-show="! loading">Terima {{ (int) $order->amount_paid > 0 ? 'pelunasan' : 'lunas' }} <span class="tabular ml-1">{{ $rupiah($order->remainingAmount()) }}</span></span>
                                <span x-show="loading" x-cloak>Menyimpan...</span>
                            </button>
                        </form>
                    </div>
                @endif

                @if ($order->payments->isNotEmpty())
                    <div class="mt-4 border-t border-stone-200 pt-3">
                        <p class="text-xs font-bold text-stone-700">Riwayat pembayaran</p>
                        <ul class="mt-2 space-y-1.5 text-xs">
                            @foreach ($order->payments as $payment)
                                <li class="rounded-md border border-stone-200 bg-paper/60 px-2.5 py-2">
                                    <div class="flex items-center justify-between gap-2 font-bold text-ink">
                                        <span>{{ $payment->purposeLabel() }}, {{ $payment->paymentTypeLabel() }}</span>
                                        <span class="tabular">{{ $rupiah((int) $payment->gross_amount) }}</span>
                                    </div>
                                    <p class="mt-0.5 text-stone-600">
                                        {{ $payment->status === \App\Models\Order::PAYMENT_PAID ? 'Diterima' : $payment->statusLabel() }}
                                        @if ($payment->paid_at)
                                            , {{ $payment->paid_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                                        @endif
                                        @if ($payment->receiver)
                                            , diterima {{ $payment->receiver->name }}
                                        @elseif ($payment->method !== 'cash')
                                            , ID {{ $payment->provider_transaction_id ?: '-' }}
                                        @endif
                                    </p>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </section>

            <section aria-labelledby="data-pelanggan-heading" class="rounded-lg border border-stone-300 bg-white p-5">
                <h2 id="data-pelanggan-heading" class="border-b-2 border-ink pb-2.5 text-sm font-black text-ink">Data pelanggan dan pengambilan</h2>

                <dl class="mt-3 space-y-2.5 text-xs">
                    <div>
                        <dt class="text-stone-600">Akun pelanggan</dt>
                        <dd class="font-bold text-ink">{{ $order->user?->name }} ({{ $order->user?->email }})</dd>
                    </div>
                    <div>
                        <dt class="text-stone-600">Penerima &amp; telepon</dt>
                        <dd class="font-bold text-ink">{{ $order->recipient_name }}, {{ $order->recipient_phone }}</dd>
                    </div>
                    <div>
                        <dt class="text-stone-600">Pengambilan</dt>
                        <dd class="font-bold text-ink">{{ $order->isPickup() ? 'Ambil di toko' : 'Kirim ke alamat' }}</dd>
                        <dd class="mt-0.5 text-stone-700">{{ $order->isPickup() ? $order->branch_snapshot : $order->shipping_address }}</dd>
                    </div>
                    @if ($order->customer_notes)
                        <div>
                            <dt class="text-stone-600">Catatan pelanggan</dt>
                            <dd class="text-stone-800">{{ $order->customer_notes }}</dd>
                        </div>
                    @endif
                </dl>

                @if ($whatsappUrl)
                    <a
                        href="{{ $whatsappUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="mt-4 flex min-h-11 w-full items-center justify-center rounded-lg border border-ink bg-white px-4 text-sm font-bold text-ink hover:bg-ink hover:text-white"
                    >
                        Hubungi pelanggan lewat WhatsApp<span class="sr-only"> (tab baru)</span>
                    </a>
                @endif
            </section>
        </aside>
    </div>
@endsection
