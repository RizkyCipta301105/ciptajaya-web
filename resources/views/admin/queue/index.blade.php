@extends('layouts.admin')

@section('title', 'Antrean Kerja')
@section('header', 'Antrean Kerja')

@php
    use App\Models\Order;
    use App\Models\Product;

    $formatSize = fn (?float $value): string => rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',');
@endphp

@section('content')
    <div class="flex flex-col gap-1">
        @if ($entries->isNotEmpty())
            <p class="text-lg font-black text-ink">
                <span class="tabular">{{ $entries->count() }}</span> pesanan menunggu dikerjakan{!! $overdueCount > 0 ? '<span class="text-magenta-deep">, <span class="tabular">'.(int) $overdueCount.'</span> lewat estimasi</span>' : '' !!}
            </p>
        @endif
        <p class="max-w-3xl text-sm text-stone-600">
            Pesanan yang boleh dikerjakan: sudah lunas, DP-nya sudah masuk, atau dibayar tunai saat ambil. Urut dari yang paling dulu masuk antrean.
            Perkiraan selesai dihitung dari tanggal masuk antrean ditambah lama pengerjaan terpanjang di pesanan itu.
            Begitu ditandai siap diambil, pesanan keluar dari antrean.
        </p>
    </div>

    @if ($entries->isEmpty())
        <section class="mt-6 rounded-lg border border-dashed border-stone-400 bg-white px-5 py-10 text-center">
            <h2 class="text-base font-black text-ink">Antrean kosong.</h2>
            <p class="mx-auto mt-2 max-w-md text-sm text-stone-600">
                Semua pesanan sudah siap diambil. Pesanan baru masuk ke sini otomatis: bayar tunai saat ambil langsung masuk, pesanan online setelah lunas, dan pesanan ber-DP setelah DP masuk.
            </p>
            <a href="{{ route('admin.orders.index') }}" class="mt-4 inline-flex h-11 items-center rounded-lg border border-ink px-4 text-sm font-bold text-ink hover:bg-ink hover:text-white">
                Lihat semua pesanan
            </a>
        </section>
    @else
        <ol class="mt-5 space-y-3" aria-label="Urutan antrean">
            @foreach ($entries as $entry)
                @php
                    /** @var Order $order */
                    $order = $entry['order'];
                    $dueDate = $entry['due_date'];
                    $readyLabel = $order->isPickup() ? 'Siap diambil' : 'Siap dikirim';
                @endphp
                <li class="rounded-lg border bg-white p-4 sm:p-5 {{ $entry['is_overdue'] ? 'border-magenta border-l-4 border-l-magenta' : 'border-stone-300' }}">
                    <div class="grid gap-4 lg:grid-cols-[4rem_minmax(0,1fr)_minmax(0,15rem)_auto] lg:items-start">
                        <p class="flex items-baseline gap-2 lg:block">
                            <span class="text-xs font-bold text-stone-600 lg:block">Antrean</span>
                            <span class="tabular text-2xl font-black {{ $entry['is_overdue'] ? 'text-magenta-deep' : 'text-ink' }}">{{ $entry['position'] }}</span>
                        </p>

                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                <a href="{{ route('admin.orders.show', $order) }}" class="inline-flex min-h-11 items-center font-extrabold text-ink hover:underline">
                                    {{ $order->order_number }}
                                </a>
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $order->statusBadgeClass() }}">
                                    {{ $order->statusLabel() }}
                                </span>
                            </div>
                            <p class="text-sm font-bold text-ink">{{ $order->recipient_name }}</p>
                            <p class="text-xs text-stone-600">
                                Masuk antrean {{ $entry['queued_at']->translatedFormat('j M Y, H.i') }} WIB
                            </p>
                            <p class="mt-0.5 text-xs font-semibold {{ $order->isPaid() ? 'text-stone-700' : 'text-magenta-deep' }}">
                                @if ($order->isPaid())
                                    Lunas{{ $order->payment_type ? ' ('.$order->paymentTypeLabel().')' : '' }}
                                @elseif ((int) $order->amount_paid > 0)
                                    DP <span class="tabular">Rp {{ number_format($order->amount_paid, 0, ',', '.') }}</span> masuk, sisa <span class="tabular">Rp {{ number_format($order->remainingAmount(), 0, ',', '.') }}</span> saat ambil
                                @else
                                    Bayar tunai <span class="tabular">Rp {{ number_format($order->remainingAmount(), 0, ',', '.') }}</span> saat ambil
                                @endif
                            </p>

                            <ul class="mt-3 space-y-1 border-t border-dashed border-stone-200 pt-2.5 text-sm text-stone-800">
                                @foreach ($order->items as $item)
                                    @php
                                        $detail = $item->pricing_type === Product::PRICING_METERAN
                                            ? $item->qty.' pcs, '.$formatSize($item->length).' × '.$formatSize($item->width).' m'
                                            : $item->qty.' '.$item->unit_label;
                                    @endphp
                                    <li>
                                        <span class="font-bold">{{ $item->product_name }}</span><span class="text-stone-600">{{ $item->variant_name ? ' ('.$item->variant_name.')' : '' }}, {{ $detail }}</span>
                                        @if ($item->isMissingDesignFile())
                                            <span class="text-xs font-bold text-magenta-deep">belum ada file</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <dl class="grid grid-cols-2 gap-3 text-sm lg:grid-cols-1">
                            <div>
                                <dt class="text-xs font-bold text-stone-600">Perkiraan selesai</dt>
                                <dd class="mt-0.5">
                                    @if ($entry['lead_days'] === null)
                                        <span class="text-stone-700">Belum bisa dihitung</span>
                                        <span class="block text-xs text-stone-600">Produk di pesanan ini sudah dihapus dari katalog.</span>
                                    @else
                                        <span class="font-bold text-ink">
                                            @if ($entry['lead_days'] === 0)
                                                Bisa ditunggu
                                            @elseif ($dueDate->isSameDay($today))
                                                Hari ini
                                            @else
                                                {{ $dueDate->translatedFormat('l, j M') }}
                                            @endif
                                        </span>
                                        <span class="block text-xs text-stone-600">
                                            @if ($entry['lead_days'] === 0)
                                                Target selesai {{ $dueDate->isSameDay($today) ? 'hari ini' : $dueDate->translatedFormat('j M Y') }}
                                            @else
                                                {{ $entry['lead_days'] }} hari sejak masuk antrean
                                            @endif
                                        </span>
                                        @if ($entry['is_overdue'])
                                            <span class="mt-1 inline-flex rounded-md border border-magenta bg-magenta-tint px-2 py-0.5 text-xs font-bold text-magenta-deep">
                                                Lewat estimasi
                                            </span>
                                        @endif
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs font-bold text-stone-600">File desain</dt>
                                <dd class="mt-0.5">
                                    @if ($entry['files_total'] === 0)
                                        <span class="font-bold text-ink">Tidak perlu file</span>
                                    @elseif ($entry['files_revision'] > 0)
                                        <span class="font-bold text-magenta-deep">Menunggu revisi</span>
                                        <span class="block text-xs text-stone-600">{{ $entry['files_revision'] }} file perlu dikirim ulang pelanggan</span>
                                    @elseif ($entry['files_missing'] === 0 && $entry['files_unchecked'] > 0)
                                        <span class="font-bold text-magenta-deep">Belum dicek</span>
                                        <span class="block text-xs text-stone-600">{{ $entry['files_unchecked'] }} file perlu dicek sebelum cetak</span>
                                    @elseif ($entry['files_missing'] === 0)
                                        <span class="font-bold text-ink">Sudah dicek</span>
                                        <span class="block text-xs text-stone-600">{{ $entry['files_total'] }} dari {{ $entry['files_total'] }} item siap cetak</span>
                                    @else
                                        <span class="font-bold text-magenta-deep">Kurang {{ $entry['files_missing'] }} file</span>
                                        <span class="block text-xs text-stone-600">{{ $entry['files_total'] - $entry['files_missing'] }} dari {{ $entry['files_total'] }} item sudah ada</span>
                                    @endif
                                </dd>
                            </div>
                        </dl>

                        <div class="flex flex-col gap-2 sm:flex-row lg:flex-col">
                            @if (! $order->isReadyToPrint())
                                <a href="{{ route('admin.orders.show', $order) }}" class="inline-flex h-11 w-full items-center justify-center whitespace-nowrap rounded-lg bg-ink px-4 text-sm font-bold text-white hover:bg-ink-deep">
                                    Cek file dulu
                                </a>
                            @else
                                @if ($order->status !== Order::STATUS_PROCESSING)
                                    <form method="POST" action="{{ route('admin.orders.status', $order) }}" x-data="{ loading: false }" x-on:submit="loading = true" x-on:pageshow.window="loading = false">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="{{ Order::STATUS_PROCESSING }}">
                                        <input type="hidden" name="kembali" value="antrean">
                                        <button type="submit" x-bind:disabled="loading" x-bind:aria-busy="loading" class="inline-flex h-11 w-full items-center justify-center whitespace-nowrap rounded-lg border border-ink px-4 text-sm font-bold text-ink hover:bg-ink hover:text-white disabled:opacity-70 cursor-pointer">
                                            <span x-show="! loading">Mulai kerjakan</span>
                                            <span x-show="loading" x-cloak>Menyimpan...</span>
                                        </button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('admin.orders.status', $order) }}" x-data="{ loading: false }" x-on:submit="loading = true" x-on:pageshow.window="loading = false">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ Order::STATUS_READY_OR_SHIPPED }}">
                                    <input type="hidden" name="kembali" value="antrean">
                                    <button type="submit" x-bind:disabled="loading" x-bind:aria-busy="loading" class="inline-flex h-11 w-full items-center justify-center whitespace-nowrap rounded-lg bg-ink px-4 text-sm font-bold text-white hover:bg-ink-deep disabled:opacity-70 cursor-pointer">
                                        <span x-show="! loading">{{ $readyLabel }}</span>
                                        <span x-show="loading" x-cloak>Menyimpan...</span>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </li>
            @endforeach
        </ol>
    @endif
@endsection
