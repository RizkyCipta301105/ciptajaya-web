@extends('layouts.storefront')

@section('title', 'Pesanan ' . $order->order_number . ' - ' . ($siteSettings['site_name'] ?? 'Cipta Jaya Printing'))

@section('content')
    <div class="mx-auto max-w-7xl px-4 pb-20 pt-5 lg:pb-10">
        <nav aria-label="Breadcrumb" class="mb-4 flex flex-wrap items-center gap-x-1.5 text-xs text-stone-500">
            <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center hover:text-ink hover:underline">Beranda</a>
            <span>/</span>
            <a href="{{ route('orders.index') }}" class="inline-flex min-h-11 items-center hover:text-ink hover:underline">Transaksi</a>
            <span>/</span>
            <span class="font-semibold text-stone-800">{{ $order->order_number }}</span>
        </nav>

        @if (session('order_created'))
            <div role="status" class="mb-5 rounded-2xl border border-ink bg-white p-5 text-ink">
                <h1 class="text-lg font-extrabold">Pesanan Berhasil Dibuat!</h1>
                <p class="mt-1 text-sm">
                    Nomor pesanan Anda adalah <strong>{{ $order->order_number }}</strong> dengan status
                    <strong>{{ $order->statusLabel() }}</strong>.
                </p>
            </div>
        @endif

        <x-order-stepper :current="$order->stepperNumber()" />

        @if ($errors->any())
            <div role="alert" class="mb-5 rounded-xl border border-magenta bg-magenta-tint p-4 text-sm text-magenta-deep">
                <ul class="list-disc pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid gap-6 lg:grid-cols-12">
            {{-- Left Column: Order Items & Design File Upload/Download --}}
            <div class="space-y-4 lg:col-span-8">
                <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-stone-100 pb-4">
                        <div>
                            <p class="text-xs font-semibold text-stone-500">Nomor Pesanan</p>
                            <h2 class="text-lg font-extrabold text-stone-900">{{ $order->order_number }}</h2>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full border px-3 py-1 text-xs font-extrabold {{ $order->paymentStatusBadgeClass() }}">
                                Pembayaran: {{ $order->paymentStatusLabel() }}
                            </span>
                            <span class="rounded-full border px-3 py-1 text-xs font-extrabold {{ $order->statusBadgeClass() }}">
                                {{ $order->statusLabel() }}
                            </span>
                        </div>
                    </div>

                    <div
                        data-payment-poll-url="{{ route('orders.payment-status', $order) }}"
                        data-clean-url="{{ route('orders.show', $order) }}"
                        data-payment-status="{{ $order->payment_status }}"
                        hidden
                        role="status"
                        class="mt-4 flex items-center gap-3 rounded-xl border border-stone-300 bg-paper px-4 py-3 text-xs font-semibold text-ink"
                    >
                        <progress aria-label="Memeriksa status pembayaran" class="loading-spinner"></progress>
                        <span data-poll-message>Menunggu konfirmasi pembayaran... Halaman akan diperbarui otomatis.</span>
                    </div>

                    <div class="mt-4 divide-y divide-stone-100">
                        @foreach ($order->items as $item)
                            <div class="py-4 first:pt-0 last:pb-0">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <p class="text-sm font-extrabold text-stone-900">{{ $item->product_name }}</p>
                                        <p class="mt-0.5 text-xs text-stone-600">
                                            SKU: {{ $item->product_sku }}
                                            @if ($item->variant_name)
                                                &bull; Bahan: {{ $item->variant_name }}
                                            @endif
                                        </p>
                                        <p class="mt-1 text-xs text-stone-700">
                                            @if ($item->pricing_type === 'meteran')
                                                Ukuran {{ number_format($item->length, 2) }}m &times; {{ number_format($item->width, 2) }}m
                                                ({{ number_format($item->area, 2) }} m&sup2;/pcs) &bull;
                                            @endif
                                            Jumlah: <strong>{{ $item->qty }} {{ $item['pricing_type'] === 'meteran' ? 'pcs' : $item->unit_label }}</strong>
                                            &bull; Harga satuan: Rp {{ number_format($item->unit_price, 0, ',', '.') }}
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
                                    <p class="whitespace-nowrap text-base font-extrabold text-ink">
                                        Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                                    </p>
                                </div>

                                {{-- File Desain Status & Action --}}
                                @if ($item->isFileApprovedViaWhatsapp())
                                    <div class="mt-3 rounded-xl border border-stone-200 bg-stone-50 p-3.5">
                                        <p class="text-xs font-bold text-ink">File desain diterima via WhatsApp</p>
                                        <p class="mt-1 text-xs text-stone-700">Sudah dicek toko, siap dicetak.</p>
                                    </div>
                                @elseif (! $item->hasDesignFile() && ! $item->isMissingDesignFile())
                                    <p class="mt-3 text-xs text-stone-600">Tidak perlu file desain.</p>
                                @else
                                <div class="mt-3 rounded-xl border border-stone-200 bg-stone-50 p-3.5">
                                    @if ($item->hasDesignFile())
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div>
                                                <p class="text-xs font-bold text-ink">File desain tersimpan</p>
                                                <p class="text-xs text-stone-700">{{ $item->design_file_name }}</p>
                                                @if ($item->pdfPageSummary())
                                                    <p class="text-xs text-stone-700">{{ $item->pdfPageSummary() }}</p>
                                                @endif
                                            </div>
                                            <a href="{{ route('orders.items.download', [$order, $item]) }}"
                                               class="inline-flex min-h-11 items-center rounded-lg border border-ink bg-white px-3 text-xs font-bold text-ink hover:bg-ink hover:text-white">
                                                Unduh File Desain
                                            </a>
                                        </div>

                                        @if ($item->isFileApproved())
                                            <p class="mt-2 text-xs font-bold text-ink">Sudah dicek toko, siap dicetak.</p>
                                        @elseif ($item->needsFileRevision())
                                            <div role="status" class="mt-3 rounded-lg border border-magenta bg-magenta-tint p-3 text-sm text-magenta-deep">
                                                <p class="font-bold">Toko minta revisi file ini</p>
                                                @if ($item->file_review_note)
                                                    <p class="mt-1 text-ink">{{ $item->file_review_note }}</p>
                                                @endif
                                                <p class="mt-1 text-xs text-stone-700">Kirim file yang sudah diperbaiki di bawah. Pesanan dikerjakan setelah file baru dicek.</p>
                                            </div>
                                            <div class="mt-3">
                                                @include('storefront.partials.design-upload-form', ['label' => 'Kirim file revisi'])
                                            </div>
                                        @else
                                            <p class="mt-2 text-xs text-stone-700">Menunggu dicek toko sebelum dicetak. Kalau salah file, ganti di bawah selama belum dicek.</p>
                                            <div class="mt-2">
                                                @include('storefront.partials.design-upload-form', ['label' => 'Ganti file'])
                                            </div>
                                        @endif
                                    @else
                                        <div class="mb-2 flex items-center justify-between">
                                            <span class="rounded border border-magenta bg-magenta-tint px-2 py-0.5 text-xs font-bold text-magenta-deep">
                                                Menunggu File Desain
                                            </span>
                                            <span class="text-xs text-stone-500">PDF, JPG, PNG, ZIP, RAR (maks. 50 MB)</span>
                                        </div>

                                        @include('storefront.partials.design-upload-form', ['label' => 'Upload file desain'])
                                    @endif
                                </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Right Column: Order Metadata & Payment Placeholder --}}
            <aside class="space-y-4 lg:col-span-4">
                <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-xs">
                    <h2 class="text-base font-extrabold text-stone-900">Informasi Pesanan</h2>

                    <dl class="mt-4 space-y-2.5 text-xs">
                        <div>
                            <dt class="text-stone-500">Tanggal Pemesanan</dt>
                            <dd class="font-bold text-stone-900">{{ $order->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</dd>
                        </div>
                        @if ($queuePosition)
                            <div>
                                <dt class="text-stone-500">Nomor antrean</dt>
                                <dd class="text-sm font-extrabold text-ink">Ke-{{ $queuePosition['position'] }} dari {{ $queuePosition['total'] }} pesanan</dd>
                                <dd class="mt-0.5 text-stone-600">Urutan kerja toko, dihitung dari waktu pesanan masuk antrean. Bisa berubah kalau ada pesanan di depan yang selesai.</dd>
                            </div>
                        @endif
                        <div>
                            <dt class="text-stone-500">Perkiraan Selesai</dt>
                            <dd class="text-sm font-extrabold text-ink">{{ $order->estimatedCompletionLabel() }}</dd>
                            @php
                                $dueDate = $order->estimatedCompletionDate();
                                $isOpen = ! in_array($order->status, [\App\Models\Order::STATUS_READY_OR_SHIPPED, \App\Models\Order::STATUS_COMPLETED, \App\Models\Order::STATUS_CANCELLED], true);
                            @endphp
                            @if ($isOpen)
                                <dd class="mt-0.5 text-stone-600">
                                    @php $queuedAt = $order->queuedAtLocal(); @endphp
                                    @if ($queuedAt === null)
                                        Perkiraan dihitung dari tanggal {{ $order->requiresDownPayment() ? 'DP masuk' : 'bayar' }} ditambah lama pengerjaan produk.
                                    @elseif ($dueDate === null)
                                        Produk di pesanan ini sudah tidak ada di katalog, jadi lama pengerjaannya belum bisa dihitung.
                                    @elseif ($order->leadTimeDays() === 0)
                                        Dikerjakan di hari pesanan masuk antrean, {{ $queuedAt->translatedFormat('j F Y') }}.
                                    @else
                                        {{ $order->leadTimeDays() }} hari pengerjaan sejak pesanan masuk antrean, {{ $queuedAt->translatedFormat('j F Y') }}.
                                    @endif
                                </dd>
                                @if ($order->status === \App\Models\Order::STATUS_WAITING_FILE)
                                    <dd class="mt-0.5 font-semibold text-magenta-deep">File desain belum lengkap. Unggah filenya supaya pesanan bisa dikerjakan.</dd>
                                @elseif ($order->isPastEstimate())
                                    <dd class="mt-0.5 font-semibold text-magenta-deep">Pesanan belum siap sesuai perkiraan. Kalau belum ada kabar, tanyakan ke toko lewat WhatsApp.</dd>
                                @endif
                            @endif
                        </div>
                        <div>
                            <dt class="text-stone-500">Penerima</dt>
                            <dd class="font-bold text-stone-900">{{ $order->recipient_name }} ({{ $order->recipient_phone }})</dd>
                        </div>
                        <div>
                            <dt class="text-stone-500">Pengambilan</dt>
                            <dd class="font-bold text-stone-900">
                                {{ $order->isPickup() ? 'Ambil di toko' : 'Kirim ke alamat' }}
                            </dd>
                            <dd class="mt-0.5 text-stone-600">
                                {{ $order->isPickup() ? $order->branch_snapshot : $order->shipping_address }}
                            </dd>
                        </div>
                        @if ($order->customer_notes)
                            <div>
                                <dt class="text-stone-500">Catatan Pesanan</dt>
                                <dd class="text-stone-700">{{ $order->customer_notes }}</dd>
                            </div>
                        @endif
                        @if ($order->payment_type)
                            <div>
                                <dt class="text-stone-500">Metode Pembayaran</dt>
                                <dd class="font-bold text-stone-900">{{ $order->paymentTypeLabel() }}</dd>
                            </div>
                        @endif
                        @if ($order->paid_at)
                            <div>
                                <dt class="text-stone-500">Tanggal Pembayaran</dt>
                                <dd class="font-bold text-ink">{{ $order->paid_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</dd>
                            </div>
                        @endif
                    </dl>

                    @php
                        $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
                        $nextAmount = $order->nextPaymentAmount();
                        $payingDp = ! $order->isDownPaymentSettled();
                    @endphp

                    <dl class="mt-4 space-y-2 border-t border-stone-200 pt-3 text-sm">
                        <div class="flex items-center justify-between text-stone-700">
                            <dt>Cara bayar</dt>
                            <dd class="font-bold text-ink">{{ $order->paymentMethodLabel() }}</dd>
                        </div>
                        <div class="flex items-center justify-between border-t border-stone-100 pt-2.5">
                            <dt class="font-extrabold text-stone-900">Total</dt>
                            <dd class="tabular text-xl font-extrabold text-ink">{{ $rupiah((int) $order->total_amount) }}</dd>
                        </div>
                        @if ($order->requiresDownPayment())
                            <div class="flex items-center justify-between text-stone-700">
                                <dt>DP {{ \App\Models\Order::DOWN_PAYMENT_PERCENT }}%</dt>
                                <dd class="tabular font-bold text-ink">{{ $rupiah((int) $order->down_payment_amount) }}</dd>
                            </div>
                        @endif
                        @if ((int) $order->amount_paid > 0 && ! $order->isPaid())
                            <div class="flex items-center justify-between text-stone-700">
                                <dt>Sudah dibayar</dt>
                                <dd class="tabular font-bold text-ink">{{ $rupiah((int) $order->amount_paid) }}</dd>
                            </div>
                            <div class="flex items-center justify-between text-stone-700">
                                <dt>Sisa</dt>
                                <dd class="tabular font-bold text-ink">{{ $rupiah($order->remainingAmount()) }}</dd>
                            </div>
                        @endif
                    </dl>

                    <div class="mt-5 space-y-2.5" data-payment-actions>
                        <p role="alert" data-pay-error hidden class="rounded-lg border border-magenta bg-magenta-tint px-3 py-2 text-sm font-semibold text-magenta-deep"></p>

                        @if ($order->isPaid())
                            <p class="rounded-xl border border-ink bg-paper px-4 py-3 text-center text-sm font-bold text-ink">
                                Lunas{{ $order->payment_type ? ' ('.$order->paymentTypeLabel().')' : '' }}
                            </p>
                            @can('downloadReceipt', $order)
                                <a href="{{ route('orders.receipt', $order) }}" class="inline-flex h-11 w-full items-center justify-center rounded-xl border border-ink bg-white px-4 text-sm font-bold text-ink hover:bg-ink hover:text-white">
                                    Unduh receipt (PDF)
                                </a>
                            @endcan
                        @elseif ($order->status === \App\Models\Order::STATUS_CANCELLED)
                            <p class="rounded-xl border border-stone-300 bg-stone-100 px-4 py-3 text-center text-sm font-bold text-stone-700">Pesanan dibatalkan, tidak perlu dibayar.</p>
                        @else
                            <p class="rounded-xl border border-stone-400 bg-paper px-4 py-3 text-sm text-ink">
                                @if ($payingDp)
                                    Pesanan mulai dikerjakan setelah DP <strong class="tabular">{{ $rupiah($nextAmount) }}</strong> masuk.
                                    Bayar DP tunai di toko atau online di bawah. Sisanya dibayar saat mengambil.
                                @elseif ($order->isCashPayment() || (int) $order->amount_paid > 0)
                                    Bayar <strong class="tabular">{{ $rupiah($order->remainingAmount()) }}</strong> tunai saat mengambil pesanan di toko.
                                    Kalau mau, bisa juga dibayar online sekarang.
                                @else
                                    Pesanan dikerjakan setelah pembayaran online <strong class="tabular">{{ $rupiah($nextAmount) }}</strong> lunas.
                                @endif
                            </p>

                            @if ($order->payment_status === \App\Models\Order::PAYMENT_EXPIRED)
                                <p class="text-sm text-stone-700">Batas waktu bayar online sudah lewat. Kamu masih bisa bayar tunai di toko, atau tanyakan ke toko lewat WhatsApp.</p>
                            @elseif ($order->payment_status === \App\Models\Order::PAYMENT_FAILED)
                                <p class="text-sm text-stone-700">Pembayaran online sebelumnya belum berhasil. Tombol di bawah membuat tagihan baru.</p>
                            @endif

                            @if ($order->canBePaid() && auth()->user()->can('pay', $order))
                                <button
                                    type="button"
                                    data-pay-order="{{ route('orders.pay', $order) }}"
                                    class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-xl px-4 text-sm font-bold disabled:opacity-60 cursor-pointer {{ $order->isCashPayment() && ! $payingDp ? 'border border-ink bg-white text-ink hover:bg-ink hover:text-white' : 'bg-magenta text-white hover:bg-magenta-deep' }}"
                                >
                                    <progress aria-label="Membuat tagihan pembayaran" class="loading-spinner" hidden></progress>
                                    <span>{{ $payingDp ? 'Bayar DP online' : 'Bayar online' }} <span class="tabular">{{ $rupiah($nextAmount) }}</span></span>
                                </button>
                                <p class="text-center text-xs text-stone-600">{{ \App\Services\PaymentGateway::isSimulation() ? 'Mode demo: pembayaran disimulasikan, tidak ada uang yang ditarik.' : 'Lewat Xendit: QRIS, virtual account, atau e-wallet.' }}</p>
                            @endif
                        @endif
                    </div>
                </div>
            </aside>
        </div>
    </div>
@endsection
