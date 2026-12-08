<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Receipt {{ $order->order_number }}</title>
    <style>
        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 11px;
            color: #1e293b;
            line-height: 1.45;
            margin: 0;
            padding: 20px 24px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table td {
            vertical-align: top;
        }
        .brand-title {
            font-size: 18px;
            font-weight: bold;
            color: #264A97;
            margin: 0;
        }
        .brand-tagline {
            font-size: 10px;
            color: #64748b;
            margin: 2px 0 0;
        }
        .badge-lunas {
            display: inline-block;
            padding: 3px 10px;
            background: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
            border-radius: 4px;
            font-size: 10px;
            font-weight: bold;
        }
        .section-box {
            margin-top: 14px;
            padding: 10px 12px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
        }
        .items-table {
            margin-top: 16px;
        }
        .items-table th {
            background: #264A97;
            color: #ffffff;
            padding: 7px 8px;
            text-align: left;
            font-size: 10px;
            text-transform: uppercase;
        }
        .items-table td {
            padding: 8px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }
        .text-right {
            text-align: right;
        }
        .summary-table {
            margin-top: 12px;
            width: 280px;
            margin-left: auto;
        }
        .summary-table td {
            padding: 4px 6px;
        }
        .total-row td {
            border-top: 2px solid #264A97;
            padding-top: 7px;
            font-size: 13px;
            font-weight: bold;
            color: #E41930;
        }
        .footer {
            margin-top: 22px;
            padding-top: 10px;
            border-top: 1px solid #cbd5e1;
            font-size: 10px;
            color: #475569;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td style="width: 60%;">
                @if ($logoDataUri)
                    <img src="{{ $logoDataUri }}" alt="{{ $siteName }}" style="height: 42px; width: auto; margin-bottom: 6px;">
                @else
                    <div style="display: inline-block; background: #264A97; color: #ffffff; padding: 6px 10px; border-radius: 5px; font-weight: bold; font-size: 13px; margin-bottom: 6px;">
                        {{ strtoupper(substr($siteName, 0, 1)) }}
                    </div>
                @endif
                <h1 class="brand-title">{{ $siteName }}</h1>
                @if (! empty($settings['tagline']))
                    <p class="brand-tagline">{{ $settings['tagline'] }}</p>
                @endif
            </td>
            <td class="text-right" style="width: 40%;">
                <div style="font-size: 14px; font-weight: bold; color: #0f172a;">BUKTI PEMBAYARAN</div>
                <div style="margin-top: 3px; font-size: 12px; font-weight: bold; color: #264A97;">{{ $order->order_number }}</div>
                <div style="margin-top: 5px;"><span class="badge-lunas">LUNAS</span></div>
            </td>
        </tr>
    </table>

    <table class="section-box">
        <tr>
            <td style="width: 52%; vertical-align: top; padding-right: 12px;">
                <strong>Informasi Pelanggan</strong><br>
                Akun: {{ $order->user?->name ?? '-' }} ({{ $order->user?->email ?? '-' }})<br>
                Penerima: {{ $order->recipient_name }} ({{ $order->recipient_phone }})<br>
                Pengambilan: {{ $order->isPickup() ? 'Ambil di toko' : 'Kirim ke alamat' }}<br>
                {{ $order->isPickup() ? ($order->branch_snapshot ?? '-') : ($order->shipping_address ?? '-') }}
            </td>
            <td style="width: 48%; vertical-align: top;">
                <strong>Detail Pembayaran</strong><br>
                Status Pembayaran: {{ $order->paymentStatusLabel() }}<br>
                Metode Pembayaran: {{ $order->paymentTypeLabel() }}<br>
                @foreach ($order->payments()->where('status', \App\Models\Order::PAYMENT_PAID)->orderBy('id')->get() as $receiptPayment)
                    {{ $receiptPayment->purposeLabel() }} ({{ $receiptPayment->paymentTypeLabel() }}): Rp {{ number_format($receiptPayment->gross_amount, 0, ',', '.') }}<br>
                @endforeach
                Tanggal Bayar: {{ ($order->paid_at ?? $order->updated_at)->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB<br>
                Status Pesanan: {{ $order->statusLabel() }}
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 44%;">Produk &amp; Spesifikasi</th>
                <th style="width: 16%;">Ukuran</th>
                <th style="width: 12%;" class="text-right">Qty</th>
                <th style="width: 14%;" class="text-right">Harga</th>
                <th style="width: 14%;" class="text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>
                        <strong>{{ $item->product_name }}</strong>
                        <div style="font-size: 9.5px; color: #475569;">
                            SKU: {{ $item->product_sku }}
                            @if ($item->variant_name)
                                | Bahan: {{ $item->variant_name }}
                            @endif
                        </div>
                        @if (! empty($item->finishing_snapshot))
                            <div style="font-size: 9.5px; color: #475569;">
                                Finishing: {{ collect($item->finishing_snapshot)->map(fn ($f) => "{$f['group']}: {$f['name']}")->join(', ') }}
                            </div>
                        @endif
                    </td>
                    <td>
                        @if ($item->pricing_type === 'meteran')
                            {{ number_format((float) $item->length, 2) }}m x {{ number_format((float) $item->width, 2) }}m
                            ({{ number_format((float) $item->area, 2) }} m&sup2;)
                        @else
                            {{ $item->unit_label }}
                        @endif
                    </td>
                    <td class="text-right">{{ $item->qty }} {{ $item->pricing_type === 'meteran' ? 'pcs' : $item->unit_label }}</td>
                    <td class="text-right">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                    <td class="text-right"><strong>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="summary-table">
        <tr>
            <td>Subtotal Produk</td>
            <td class="text-right">Rp {{ number_format($order->subtotal_amount, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Ongkos Kirim</td>
            <td class="text-right">
                {{ $order->isPickup() ? 'Gratis' : ($order->shipping_cost !== null ? 'Rp '.number_format($order->shipping_cost, 0, ',', '.') : 'Konfirmasi WA') }}
            </td>
        </tr>
        <tr class="total-row">
            <td>Total Dibayar</td>
            <td class="text-right">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td>
        </tr>
    </table>

    <div class="footer">
        <strong>Kontak {{ $siteName }}</strong><br>
        @if (! empty($settings['store_address']))
            Alamat: {{ $settings['store_address'] }}<br>
        @endif
        @if (! empty($settings['support_phone']) || ! empty($settings['support_email']))
            Telepon/WA: {{ $settings['support_phone'] ?? '-' }}@if (! empty($settings['support_email'])) | Email: {{ $settings['support_email'] }}@endif<br>
        @endif
        @if (! empty($settings['operational_hours']))
            Jam Operasional: {{ $settings['operational_hours'] }}
        @endif
    </div>
</body>
</html>
