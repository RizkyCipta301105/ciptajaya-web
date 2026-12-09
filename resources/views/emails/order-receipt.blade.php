<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Bukti Pembayaran {{ $order->order_number }}</title>
</head>
<body style="margin:0; padding:24px; background-color:#F6F2EA; font-family:Arial, Helvetica, sans-serif; color:#1B1A22; font-size:14px; line-height:1.5;">
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width:640px; margin:0 auto; background-color:#ffffff; border:1px solid #D6D3D1; border-radius:10px; overflow:hidden;">
        <tr>
            <td style="background-color:#1B1A22; color:#ffffff; padding:20px 24px;">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $siteName }}" style="height:36px; width:auto; background:#ffffff; padding:4px 8px; border-radius:6px; margin-bottom:8px;">
                @endif
                <h1 style="margin:0; font-size:20px; font-weight:700;">{{ $siteName }}</h1>
                <p style="margin:4px 0 0; font-size:12px; color:#FBE7EE;">Bukti Pembayaran Pesanan {{ $order->order_number }}</p>
            </td>
        </tr>

        <tr>
            <td style="padding:24px;">
                <p style="margin:0 0 12px;">Halo <strong>{{ $order->user?->name ?? $order->recipient_name }}</strong>,</p>
                <p style="margin:0 0 16px;">Pembayaran Anda telah kami terima. Berikut ringkasan transaksi Anda (salinan PDF terlampir):</p>

                <table width="100%" cellpadding="6" cellspacing="0" style="background-color:#F6F2EA; border:1px solid #D6D3D1; border-radius:6px; font-size:13px; margin-bottom:18px;">
                    <tr>
                        <td style="color:#6B655F; width:40%;">Nomor Pesanan</td>
                        <td><strong>{{ $order->order_number }}</strong></td>
                    </tr>
                    <tr>
                        <td style="color:#6B655F;">Tanggal Bayar</td>
                        <td>{{ ($order->paid_at ?? $order->updated_at)->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</td>
                    </tr>
                    <tr>
                        <td style="color:#6B655F;">Metode Pembayaran</td>
                        <td><strong>{{ $order->paymentTypeLabel() }}</strong></td>
                    </tr>
                    <tr>
                        <td style="color:#6B655F;">Status Pesanan</td>
                        <td>{{ $order->statusLabel() }}</td>
                    </tr>
                </table>

                <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse:collapse; font-size:13px; margin-bottom:16px;">
                    <thead>
                        <tr style="background-color:#F6F2EA; border-bottom:2px solid #D6D3D1; text-align:left;">
                            <th>Item Cetak</th>
                            <th style="text-align:right;">Qty</th>
                            <th style="text-align:right;">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($order->items as $item)
                            <tr style="border-bottom:1px solid #D6D3D1;">
                                <td>
                                    <strong>{{ $item->product_name }}</strong>
                                    @if ($item->variant_name)
                                        <div style="font-size:12px; color:#6B655F;">Bahan: {{ $item->variant_name }}</div>
                                    @endif
                                    @if ($item->pricing_type === 'meteran')
                                        <div style="font-size:12px; color:#6B655F;">Ukuran: {{ number_format((float) $item->length, 2) }}m x {{ number_format((float) $item->width, 2) }}m</div>
                                    @endif
                                </td>
                                <td style="text-align:right; vertical-align:top;">{{ $item->qty }} {{ $item->pricing_type === 'meteran' ? 'pcs' : $item->unit_label }}</td>
                                <td style="text-align:right; vertical-align:top;"><strong>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <table width="100%" cellpadding="4" cellspacing="0" style="font-size:13px;">
                    <tr>
                        <td style="text-align:right; color:#6B655F;">Subtotal Cetak:</td>
                        <td style="text-align:right; width:140px;">Rp {{ number_format($order->subtotal_amount, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td style="text-align:right; font-size:15px; font-weight:700; color:#1B1A22;">Total Dibayar:</td>
                        <td style="text-align:right; font-size:16px; font-weight:700; color:#C0185A;">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td>
                    </tr>
                </table>

                <p style="margin:20px 0 0; font-size:12px; color:#57534D; border-top:1px solid #D6D3D1; padding-top:14px;">
                    <strong>{{ $siteName }}</strong><br>
                    @if (! empty($settings['store_address']))
                        {{ $settings['store_address'] }}<br>
                    @endif
                    Telp/WA: {{ $settings['support_phone'] ?? '-' }}@if (! empty($settings['support_email'])) &bull; Email: {{ $settings['support_email'] }}@endif<br>
                    Jam Operasional: {{ $settings['operational_hours'] ?? '-' }}
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
