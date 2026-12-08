@extends('layouts.admin')

@section('title', 'Laporan Penjualan')
@section('header', 'Laporan Penjualan')
@section('inline_errors', 'ya')

@php
    $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
    $hasData = $summary['orders_count'] > 0;
    $hiddenDays = (int) $period->start->diffInDays($period->end) + 1 - $daily->count();
@endphp

@section('content')
    {{-- Filter periode --}}
    <section aria-labelledby="filter-heading" class="rounded-2xl border border-stone-200 bg-white p-4 sm:p-5">
        <h2 id="filter-heading" class="text-sm font-extrabold text-stone-900">Periode</h2>

        <div class="mt-3 flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
            <ul class="flex flex-wrap gap-2">
                @foreach ($presets as $key => $label)
                    @php $isActive = $period->key === $key; @endphp
                    <li>
                        <a
                            href="{{ route('admin.reports.index', ['periode' => $key]) }}"
                            @if ($isActive) aria-current="page" @endif
                            class="inline-flex h-11 items-center rounded-lg border px-4 text-sm font-bold {{ $isActive ? 'border-magenta bg-magenta text-white' : 'border-stone-400 text-stone-700 hover:border-ink hover:text-ink' }}"
                        >
                            {{ $label }}
                        </a>
                    </li>
                @endforeach
            </ul>

            <form
                method="GET"
                action="{{ route('admin.reports.index') }}"
                x-data="{ loading: false }"
                x-on:submit="loading = true"
                x-on:pageshow.window="loading = false"
                class="flex flex-wrap items-start gap-2"
            >
                <input type="hidden" name="periode" value="{{ \App\Services\Reports\ReportPeriod::CUSTOM }}">
                @foreach (['dari' => ['Dari tanggal', $period->start], 'sampai' => ['Sampai tanggal', $period->end]] as $field => [$label, $date])
                    <div>
                        <label for="{{ $field }}" class="block text-xs font-bold text-stone-600">{{ $label }}</label>
                        <input
                            id="{{ $field }}"
                            name="{{ $field }}"
                            type="date"
                            required
                            value="{{ old($field, $period->isCustom() ? $date->toDateString() : '') }}"
                            @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror
                            class="mt-1 h-11 rounded-lg border bg-white px-3 text-sm focus:border-ink {{ $errors->has($field) ? 'border-magenta-deep' : ($period->isCustom() ? 'border-magenta' : 'border-stone-500') }}"
                        >
                        @error($field)
                            <p id="{{ $field }}-error" class="mt-1 max-w-48 text-xs font-semibold text-magenta-deep">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach
                <button
                    type="submit"
                    x-bind:disabled="loading"
                    x-bind:aria-busy="loading"
                    class="mt-1 inline-flex h-11 w-full items-center justify-center rounded-lg bg-ink px-4 text-sm font-bold text-white hover:bg-ink-deep disabled:opacity-70 sm:mt-5 sm:w-auto"
                >
                    <span x-show="! loading">Tampilkan</span>
                    <span x-show="loading" x-cloak>Memuat laporan...</span>
                </button>
            </form>
        </div>
    </section>

    <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="text-lg font-extrabold text-stone-900">{{ $period->label() }}</h2>
            <p class="mt-1 text-xs text-stone-600">Hanya pesanan yang sudah lunas, dihitung dari waktu bayar (WIB).</p>
        </div>

        @if ($hasData)
            <a
                href="{{ route('admin.reports.export', $period->query()) }}"
                class="inline-flex h-11 items-center justify-center gap-2 rounded-lg border border-ink px-4 text-sm font-bold text-ink hover:bg-ink hover:text-white"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v12m0 0l-4-4m4 4l4-4M4 20h16" />
                </svg>
                Ekspor CSV
            </a>
        @endif
    </div>

    @if (! $hasData)
        <section class="mt-4 rounded-2xl border border-dashed border-stone-300 bg-white px-5 py-10 text-center">
            @if ($lastPaidAt === null)
                <p class="text-base font-extrabold text-stone-900">Belum ada pesanan yang lunas.</p>
                <p class="mx-auto mt-2 max-w-md text-sm text-stone-600">
                    Laporan terisi sendiri begitu ada pembayaran lunas lewat Xendit, atau pesanan yang ditandai Dibayar di halaman pesanan.
                </p>
            @else
                <p class="text-base font-extrabold text-stone-900">Belum ada pesanan lunas pada periode ini.</p>
                <p class="mx-auto mt-2 max-w-md text-sm text-stone-600">
                    Pesanan yang belum dibayar, gagal, atau kedaluwarsa tidak masuk laporan.
                    Pesanan lunas terakhir dibayar {{ $lastPaidAt->translatedFormat('j F Y') }}. Coba pilih periode yang mencakup tanggal itu.
                </p>
            @endif
            <a href="{{ route('admin.orders.index') }}" class="mt-4 inline-flex h-11 items-center rounded-lg border border-stone-400 px-4 text-sm font-bold text-stone-700 hover:border-ink hover:text-ink">
                Buka daftar pesanan
            </a>
        </section>

        @include('admin.reports.partials.profit')
    @else
        {{-- Ringkasan --}}
        <dl class="mt-4 grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-stone-200 bg-white p-5">
                <dt class="text-xs font-bold text-stone-600">Pesanan lunas</dt>
                <dd class="tabular mt-2 text-3xl font-extrabold text-ink">{{ number_format($summary['orders_count'], 0, ',', '.') }}</dd>
            </div>
            <div class="rounded-2xl border border-stone-200 bg-white p-5">
                <dt class="text-xs font-bold text-stone-600">Omzet</dt>
                <dd class="tabular mt-2 text-3xl font-extrabold text-ink">{{ $rupiah($summary['revenue']) }}</dd>
            </div>
            <div class="rounded-2xl border border-stone-200 bg-white p-5">
                <dt class="text-xs font-bold text-stone-600">Rata-rata per pesanan</dt>
                <dd class="tabular mt-2 text-3xl font-extrabold text-ink">{{ $rupiah($summary['average']) }}</dd>
            </div>
        </dl>

        @include('admin.reports.partials.profit')

        <div class="mt-6 grid gap-6 xl:grid-cols-2">
            {{-- Omzet per hari --}}
            <section aria-labelledby="daily-heading" class="rounded-2xl border border-stone-200 bg-white p-5">
                <h2 id="daily-heading" class="text-sm font-extrabold text-stone-900">Omzet per hari</h2>

                <div class="mt-3 overflow-x-auto">
                    <table class="w-full border-collapse text-left text-sm">
                        <thead>
                            <tr class="border-b border-stone-200 text-xs font-bold text-stone-600">
                                <th scope="col" class="py-2.5 pr-4">Tanggal</th>
                                <th scope="col" class="py-2.5 pr-4 text-right">Pesanan</th>
                                <th scope="col" class="py-2.5 text-right">Omzet</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach ($daily as $day)
                                <tr>
                                    <td class="py-3 pr-4 text-stone-900">{{ $day['date']->translatedFormat('l, j F Y') }}</td>
                                    <td class="tabular py-3 pr-4 text-right">{{ number_format($day['orders_count'], 0, ',', '.') }}</td>
                                    <td class="tabular py-3 text-right font-bold text-ink">{{ $rupiah($day['revenue']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        @if ($daily->count() > 1)
                            <tfoot>
                                <tr class="border-t-2 border-stone-300 font-extrabold text-ink">
                                    <th scope="row" class="py-3 pr-4">Total</th>
                                    <td class="tabular py-3 pr-4 text-right">{{ number_format($summary['orders_count'], 0, ',', '.') }}</td>
                                    <td class="tabular py-3 text-right">{{ $rupiah($summary['revenue']) }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>

                @if ($hiddenDays > 0)
                    <p class="mt-3 text-xs text-stone-600">{{ $hiddenDays }} hari lain di periode ini tidak ada pesanan lunas, jadi tidak ditampilkan.</p>
                @endif
            </section>

            {{-- Layanan terlaris --}}
            <section aria-labelledby="products-heading" class="rounded-2xl border border-stone-200 bg-white p-5">
                <h2 id="products-heading" class="text-sm font-extrabold text-stone-900">Layanan terlaris</h2>

                <div class="mt-3 overflow-x-auto">
                    <table class="w-full border-collapse text-left text-sm">
                        <thead>
                            <tr class="border-b border-stone-200 text-xs font-bold text-stone-600">
                                <th scope="col" class="py-2.5 pr-4">Layanan</th>
                                <th scope="col" class="py-2.5 pr-4 text-right">Pesanan</th>
                                <th scope="col" class="py-2.5 pr-4 text-right">Jumlah</th>
                                <th scope="col" class="py-2.5 text-right">Omzet</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach ($products as $product)
                                <tr>
                                    <td class="py-3 pr-4 font-semibold text-stone-900">{{ $product['name'] }}</td>
                                    <td class="tabular py-3 pr-4 text-right">{{ number_format($product['orders_count'], 0, ',', '.') }}</td>
                                    <td class="tabular whitespace-nowrap py-3 pr-4 text-right">
                                        @if ($product['area'] !== null)
                                            {{ number_format($product['area'], 2, ',', '.') }} m²
                                            <span class="block text-xs text-stone-600">{{ number_format($product['units'], 0, ',', '.') }} lembar</span>
                                        @else
                                            {{ number_format($product['units'], 0, ',', '.') }} {{ $product['unit_label'] }}
                                        @endif
                                    </td>
                                    <td class="tabular whitespace-nowrap py-3 text-right font-bold text-ink">{{ $rupiah($product['revenue']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <p class="mt-3 text-xs text-stone-600">Diurutkan dari omzet terbesar. Omzet layanan belum termasuk ongkos kirim.</p>
            </section>
        </div>
    @endif
@endsection
