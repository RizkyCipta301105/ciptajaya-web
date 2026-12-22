@extends('layouts.admin')

@section('title', 'Dashboard')
@section('header', 'Ringkasan Toko')

@php
    $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
    $signedRupiah = fn (int $amount): string => ($amount < 0 ? '-' : '').$rupiah(abs($amount));
@endphp

@section('content')
    <div class="mb-4 flex flex-col gap-1 sm:flex-row sm:items-baseline sm:justify-between">
        <p class="text-sm font-semibold text-stone-700">{{ $todayLabel }} (WIB)</p>
        <p class="text-xs text-stone-600">
            @if ($queueTotal === 0)
                Tidak ada pesanan menunggu dikerjakan.
            @else
                <span class="tabular font-bold text-ink">{{ $queueTotal }}</span> pesanan di antrean kerja{{ $overdueCount > 0 ? ", {$overdueCount} lewat estimasi" : '' }}.
            @endif
        </p>
    </div>

    {{-- Pita angka hari ini (ledger strip datar) --}}
    <dl class="grid gap-px overflow-hidden rounded-lg bg-stone-300 ring-1 ring-stone-300 sm:grid-cols-2 xl:grid-cols-4">
        <div class="min-w-0 bg-white p-4 sm:p-5">
            <dt class="text-xs font-bold text-stone-600">Pesanan hari ini</dt>
            <dd class="tabular mt-2 whitespace-nowrap text-xl font-black text-ink sm:text-2xl">{{ number_format($ordersTodayCount, 0, ',', '.') }}</dd>
            <p class="mt-1 text-xs text-stone-600">Masuk hari ini (WIB)</p>
        </div>

        <div class="min-w-0 bg-white p-4 sm:p-5">
            <dt class="text-xs font-bold text-stone-600">Omzet hari ini</dt>
            <dd class="tabular mt-2 whitespace-nowrap text-xl font-black text-ink sm:text-2xl">{{ $rupiah($revenueToday) }}</dd>
            <p class="mt-1 text-xs text-stone-600">Pesanan lunas hari ini</p>
        </div>

        <div class="min-w-0 bg-white p-4 sm:p-5">
            <dt class="text-xs font-bold text-stone-600">Omzet bulan ini</dt>
            <dd class="tabular mt-2 whitespace-nowrap text-xl font-black text-ink sm:text-2xl">{{ $rupiah($revenueMonth) }}</dd>
            <p class="mt-1 text-xs text-stone-600">Akumulasi bulan berjalan</p>
        </div>

        <div class="min-w-0 bg-white p-4 sm:p-5">
            <dt class="text-xs font-bold text-stone-600">Laba kotor bulan ini</dt>
            <dd class="tabular mt-2 whitespace-nowrap text-xl font-black sm:text-2xl {{ $monthGrossProfit < 0 ? 'text-magenta-deep' : 'text-ink' }}">
                {{ $signedRupiah($monthGrossProfit) }}
            </dd>
            @if ($monthExpenses > 0)
                <p class="mt-1 text-xs text-stone-600">
                    Pengeluaran <span class="tabular font-semibold text-stone-800">{{ $rupiah($monthExpenses) }}</span>
                </p>
            @else
                <p class="mt-1 text-xs text-stone-600">
                    Belum ada biaya dicatat.
                    <a href="{{ route('admin.expenses.create') }}" class="font-bold text-ink underline underline-offset-2 hover:text-magenta">Catat pengeluaran</a>
                </p>
            @endif
        </div>
    </dl>

    {{-- Workspace 2 kolom asimetris --}}
    <div class="mt-6 grid items-start gap-6 xl:grid-cols-[1.65fr_1fr]">
        {{-- Kolom kiri: Antrean & Tindak Lanjut --}}
        <div class="min-w-0 space-y-6">
            @if ($overdueCount > 0)
                <div role="alert" class="flex flex-col gap-3 rounded-lg border border-magenta bg-magenta-tint px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm font-bold text-magenta-deep">
                        Ada <span class="tabular">{{ $overdueCount }}</span> pesanan yang sudah lewat perkiraan selesai.
                    </p>
                    <a href="{{ route('admin.queue.index') }}" class="inline-flex h-11 shrink-0 items-center justify-center rounded-lg bg-magenta px-4 text-xs font-bold text-white hover:bg-magenta-deep">
                        Buka antrean
                    </a>
                </div>
            @endif

            <section aria-labelledby="antrean-prioritas-heading" class="rounded-lg border border-stone-300 bg-white p-5">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b-2 border-ink pb-3">
                    <h2 id="antrean-prioritas-heading" class="text-base font-black text-ink">Antrean kerja prioritas</h2>
                    <a href="{{ route('admin.queue.index') }}" class="inline-flex min-h-11 items-center text-xs font-bold text-ink underline underline-offset-4 hover:text-magenta">
                        Lihat semua antrean
                    </a>
                </div>

                @if ($urgentQueueEntries->isEmpty())
                    <div class="py-8 text-center">
                        <p class="text-sm font-bold text-ink">Tidak ada pesanan yang menunggu dikerjakan.</p>
                        <p class="mx-auto mt-1 max-w-md text-xs text-stone-600">
                            Pesanan tunai langsung masuk antrean, sedangkan pesanan online masuk setelah lunas atau DP dibayar.
                        </p>
                        <a href="{{ route('admin.orders.index') }}" class="mt-4 inline-flex h-11 items-center rounded-lg border border-ink px-4 text-xs font-bold text-ink hover:bg-ink hover:text-white">
                            Lihat daftar pesanan
                        </a>
                    </div>
                @else
                    <ol aria-label="Antrean kerja teratas">
                        @foreach ($urgentQueueEntries as $entry)
                            @php
                                $order = $entry['order'];
                                $dueDate = $entry['due_date'];
                                $needsFileCheck = $entry['files_missing'] > 0 || $entry['files_unchecked'] > 0 || $entry['files_revision'] > 0;
                            @endphp
                            <li class="{{ $loop->first ? '' : 'border-t border-dashed border-stone-300' }} py-4">
                                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between {{ $entry['is_overdue'] ? 'border-l-4 border-l-magenta pl-3' : '' }}">
                                    <div class="flex min-w-0 gap-3">
                                        <span class="tabular flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-sm font-black {{ $entry['is_overdue'] ? 'bg-magenta text-white' : 'bg-paper text-ink border border-stone-300' }}">
                                            {{ $entry['position'] }}
                                            <span class="sr-only">. Antrean ke-{{ $entry['position'] }}</span>
                                        </span>
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <a href="{{ route('admin.orders.show', $order) }}" class="text-sm font-extrabold text-ink hover:underline">
                                                    {{ $order->order_number }}
                                                </a>
                                                @if ($entry['is_overdue'])
                                                    <span class="inline-flex rounded-md border border-magenta bg-magenta-tint px-2 py-0.5 text-xs font-bold text-magenta-deep">
                                                        Lewat estimasi
                                                    </span>
                                                @elseif ($entry['lead_days'] === 0)
                                                    <span class="inline-flex rounded-md border border-ink bg-white px-2 py-0.5 text-xs font-bold text-ink">
                                                        Bisa ditunggu
                                                    </span>
                                                @elseif ($dueDate)
                                                    <span class="text-xs font-semibold text-stone-600">
                                                        Target {{ $dueDate->isSameDay($todayDate) ? 'hari ini' : $dueDate->translatedFormat('D, j M') }}
                                                    </span>
                                                @endif
                                            </div>

                                            <p class="mt-0.5 text-sm font-semibold text-stone-800">{{ $order->recipient_name }}</p>
                                            <p class="mt-0.5 line-clamp-2 break-words text-xs text-stone-600">
                                                {{ $order->items->pluck('product_name')->join(', ') }}
                                            </p>

                                            @if ($entry['files_revision'] > 0)
                                                <p class="mt-1 text-xs font-bold text-magenta-deep">Menunggu revisi file dari pelanggan</p>
                                            @elseif ($entry['files_unchecked'] > 0)
                                                <p class="mt-1 text-xs font-bold text-magenta-deep">{{ $entry['files_unchecked'] }} file belum dicek</p>
                                            @elseif ($entry['files_missing'] > 0)
                                                <p class="mt-1 text-xs font-bold text-magenta-deep">Kurang {{ $entry['files_missing'] }} file desain</p>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="flex shrink-0 gap-2 sm:flex-col">
                                        <a
                                            href="{{ route('admin.orders.show', $order) }}"
                                            class="inline-flex h-11 items-center justify-center whitespace-nowrap rounded-lg px-4 text-xs font-bold {{ $needsFileCheck ? 'bg-ink text-white hover:bg-ink-deep' : 'border border-ink bg-white text-ink hover:bg-ink hover:text-white' }}"
                                        >
                                            {{ $needsFileCheck ? 'Cek file' : 'Detail' }}
                                        </a>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>

            {{-- Perlu dicek atau ditagih --}}
            <div class="grid gap-6 md:grid-cols-2">
                <section aria-labelledby="file-belum-dicek-heading" class="min-w-0 rounded-lg border border-stone-300 bg-white p-5">
                    <div class="flex items-center justify-between gap-2 border-b-2 border-ink pb-3">
                        <h2 id="file-belum-dicek-heading" class="text-sm font-black text-ink">File belum dicek</h2>
                        <span class="tabular text-xs font-bold {{ $uncheckedFileOrders->isNotEmpty() ? 'text-magenta-deep' : 'text-stone-600' }}">
                            {{ $uncheckedFileOrders->count() }}
                        </span>
                    </div>

                    @if ($uncheckedFileOrders->isEmpty())
                        <p class="py-5 text-xs text-stone-600">Semua file yang masuk sudah diperiksa.</p>
                    @else
                        <ul class="divide-y divide-dashed divide-stone-200">
                            @foreach ($uncheckedFileOrders as $fileOrder)
                                @php
                                    $pendingCount = $fileOrder->items->filter(fn ($item) => $item->isFileAwaitingReview())->count();
                                @endphp
                                <li class="flex items-center justify-between gap-3 py-3">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-bold text-ink">{{ $fileOrder->order_number }}</p>
                                        <p class="truncate text-xs text-stone-600">
                                            {{ $fileOrder->recipient_name }}, {{ $pendingCount }} file
                                        </p>
                                    </div>
                                    <a href="{{ route('admin.orders.show', $fileOrder) }}" class="inline-flex h-11 shrink-0 items-center rounded-lg border border-ink px-3 text-xs font-bold text-ink hover:bg-ink hover:text-white">
                                        Periksa file
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                <section aria-labelledby="siap-belum-lunas-heading" class="min-w-0 rounded-lg border border-stone-300 bg-white p-5">
                    <div class="flex items-center justify-between gap-2 border-b-2 border-ink pb-3">
                        <h2 id="siap-belum-lunas-heading" class="text-sm font-black text-ink">Siap diambil, belum lunas</h2>
                        <span class="tabular text-xs font-bold {{ $unpaidReadyOrders->isNotEmpty() ? 'text-magenta-deep' : 'text-stone-600' }}">
                            {{ $unpaidReadyOrders->count() }}
                        </span>
                    </div>

                    @if ($unpaidReadyOrders->isEmpty())
                        <p class="py-5 text-xs text-stone-600">Tidak ada pesanan siap diambil yang menunggu pelunasan.</p>
                    @else
                        <ul class="divide-y divide-dashed divide-stone-200">
                            @foreach ($unpaidReadyOrders as $readyOrder)
                                <li class="flex items-center justify-between gap-3 py-3">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-bold text-ink">{{ $readyOrder->order_number }}</p>
                                        <p class="truncate text-xs text-stone-600">
                                            {{ $readyOrder->recipient_name }}, sisa <span class="tabular font-bold text-magenta-deep">{{ $rupiah($readyOrder->remainingAmount()) }}</span>
                                        </p>
                                    </div>
                                    <a href="{{ route('admin.orders.show', $readyOrder) }}" class="inline-flex h-11 shrink-0 items-center rounded-lg bg-ink px-3 text-xs font-bold text-white hover:bg-ink-deep">
                                        Terima bayar
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>
        </div>

        {{-- Kolom kanan: Alur Status (8 status vertikal) & Aksi Cepat --}}
        <aside class="min-w-0 space-y-6">
            <section aria-labelledby="status-pesanan-heading" class="rounded-lg border border-stone-300 bg-white p-5">
                <div class="flex items-center justify-between gap-2 border-b-2 border-ink pb-3">
                    <h2 id="status-pesanan-heading" class="whitespace-nowrap text-sm font-black text-ink">Status pesanan</h2>
                    <a href="{{ route('admin.orders.index') }}" class="inline-flex min-h-11 shrink-0 items-center whitespace-nowrap text-xs font-bold text-ink underline underline-offset-4 hover:text-magenta">
                        Lihat semua
                    </a>
                </div>

                <ul class="divide-y divide-dashed divide-stone-200">
                    @foreach ($statusCounts as $item)
                        <li>
                            <a
                                href="{{ route('admin.orders.index', ['status' => $item['key']]) }}"
                                class="flex min-h-11 items-center justify-between gap-3 py-2 text-sm text-stone-800 hover:text-magenta"
                            >
                                <span class="font-medium">{{ $item['label'] }}</span>
                                <span class="tabular font-extrabold {{ $item['count'] > 0 ? 'text-ink' : 'text-stone-400' }}">
                                    {{ number_format($item['count'], 0, ',', '.') }}
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section aria-labelledby="aksi-cepat-heading" class="rounded-lg border border-stone-300 bg-white p-5">
                <h2 id="aksi-cepat-heading" class="border-b-2 border-ink pb-3 text-base font-black text-ink">Aksi cepat</h2>
                <div class="mt-4 flex flex-col gap-2">
                    <a href="{{ route('admin.queue.index') }}" class="inline-flex h-11 items-center justify-center rounded-lg bg-ink px-4 text-sm font-bold text-white hover:bg-ink-deep">
                        Buka antrean kerja
                    </a>
                    <a href="{{ route('admin.expenses.create') }}" class="inline-flex h-11 items-center justify-center rounded-lg border border-ink bg-white px-4 text-sm font-bold text-ink hover:bg-ink hover:text-white">
                        Catat pengeluaran
                    </a>
                    <a href="{{ route('admin.products.create') }}" class="inline-flex h-11 items-center justify-center rounded-lg border border-stone-400 bg-white px-4 text-sm font-bold text-stone-700 hover:border-ink hover:text-ink">
                        Tambah produk baru
                    </a>
                </div>
            </section>
        </aside>
    </div>

    {{-- 5 Pesanan Terbaru --}}
    <section aria-labelledby="pesanan-terbaru-heading" class="mt-6 rounded-lg border border-stone-300 bg-white p-5">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2 border-b-2 border-ink pb-3">
            <h2 id="pesanan-terbaru-heading" class="text-base font-black text-ink">5 pesanan terbaru</h2>
            <a href="{{ route('admin.orders.index') }}" class="inline-flex min-h-11 items-center text-xs font-bold text-magenta underline underline-offset-4 hover:text-magenta-deep">
                Lihat daftar pesanan
            </a>
        </div>

        @if ($latestOrders->isEmpty())
            <p class="py-6 text-center text-sm text-stone-600">Belum ada pesanan yang masuk.</p>
        @else
            <div class="admin-table-wrapper">
                <table class="admin-responsive-table w-full border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-stone-300 text-xs font-bold text-stone-600">
                            <th scope="col" class="py-2.5 pr-4">No. pesanan</th>
                            <th scope="col" class="py-2.5 pr-4">Pelanggan</th>
                            <th scope="col" class="py-2.5 pr-4">Tanggal</th>
                            <th scope="col" class="py-2.5 pr-4">Total</th>
                            <th scope="col" class="py-2.5 pr-4">Status</th>
                            <th scope="col" class="py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-200">
                        @foreach ($latestOrders as $order)
                            <tr>
                                <td data-label="No. pesanan" class="py-3 pr-4 font-extrabold text-ink">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="hover:underline">
                                        {{ $order->order_number }}
                                    </a>
                                </td>
                                <td data-label="Pelanggan" class="py-3 pr-4 text-xs">
                                    <span class="font-bold text-ink">{{ $order->recipient_name }}</span>
                                    <span class="block text-stone-600">{{ $order->items_count }} item</span>
                                </td>
                                <td data-label="Tanggal" class="py-3 pr-4 text-xs text-stone-600">
                                    {{ $order->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                                </td>
                                <td data-label="Total" class="tabular whitespace-nowrap py-3 pr-4 font-bold text-ink">
                                    {{ $rupiah((int) $order->total_amount) }}
                                </td>
                                <td data-label="Status" class="py-3 pr-4">
                                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $order->statusBadgeClass() }}">
                                        {{ $order->statusLabel() }}
                                    </span>
                                </td>
                                <td data-actions class="py-3 text-right">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="inline-flex h-11 items-center justify-center rounded-lg border border-ink px-4 text-xs font-bold text-ink hover:bg-ink hover:text-white">
                                        Kelola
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
