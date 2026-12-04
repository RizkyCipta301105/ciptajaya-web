<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Bukti Pembayaran {{ $order->order_number }}</title>
</head>
<body style="margin:0; padding:24px; background-color:#f1f5f9; font-family:Arial, Helvetica, sans-serif; color:#1e293b; font-size:14px; line-height:1.5;">
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width:640px; margin:0 auto; background-color:#ffffff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden;">
        <tr>
            <td style="background-color:#264A97; color:#ffffff; padding:20px 24px;">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $siteName }}" style="height:36px; width:auto; background:#ffffff; padding:4px 8px; border-radius:6px; margin-bottom:8px;">
                @endif
                <h1 style="margin:0; font-size:20px; font-weight:700;">{{ $siteName }}</h1>
                <p style="margin:4px 0 0; font-size:12px; color:#dbeafe;">Bukti Pembayaran Pesanan {{ $order->order_number }}</p>
            </td>
        </tr>

        <tr>
            <td style="padding:24px;">
                <p style="margin:0 0 12px;">Halo <strong>{{ $order->user?->name ?? $order->recipient_name }}</strong>,</p>
                <p style="margin:0 0 16px;">Pembayaran Anda telah kami terima. Berikut ringkasan transaksi Anda (salinan PDF terlampir):</p>

                <table width="100%" cellpadding="6" cellspacing="0" style="background-color:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; font-size:13px; margin-bottom:18px;">
                    <tr>
                        <td style="color:#64748b; width:40%;">Nomor Pesanan</td>
                        <td><strong>{{ $order->order_number }}</strong></td>
                    </tr>
                    <tr>
                        <td style="color:#64748b;">Tanggal Bayar</td>
                        <td>{{ ($order->paid_at ?? $order->updated_at)->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</td>
                    </tr>
                    <tr>
                        <td style="color:#64748b;">Metode Pembayaran</td>
                        <td><strong>{{ $order->paymentTypeLabel() }}</strong></td>
                    </tr>
                    <tr>
                        <td style="color:#64748b;">Status Pesanan</td>
                        <td>{{ $order->statusLabel() }}</td>
                    </tr>
                </table>

                <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse:collapse; font-size:13px; margin-bottom:16px;">
                    <thead>
                        <tr style="background-color:#f1f5f9; border-bottom:2px solid #cbd5e1; text-align:left;">
                            <th>Item Cetak</th>
                            <th style="text-align:right;">Qty</th>
                            <th style="text-align:right;">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($order->items as $item)
                            <tr style="border-bottom:1px solid #e2e8f0;">
                                <td>
                                    <strong>{{ $item->product_name }}</strong>
                                    @if ($item->variant_name)
                                        <div style="font-size:12px; color:#64748b;">Bahan: {{ $item->variant_name }}</div>
                                    @endif
                                    @if ($item->pricing_type === 'meteran')
                                        <div style="font-size:12px; color:#64748b;">Ukuran: {{ number_format((float) $item->length, 2) }}m x {{ number_format((float) $item->width, 2) }}m</div>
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
                        <td style="text-align:right; color:#64748b;">Subtotal Cetak:</td>
                        <td style="text-align:right; width:140px;">Rp {{ number_format($order->subtotal_amount, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td style="text-align:right; font-size:15px; font-weight:700; color:#0f172a;">Total Dibayar:</td>
                        <td style="text-align:right; font-size:16px; font-weight:700; color:#E41930;">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td>
                    </tr>
                </table>

                <p style="margin:20px 0 0; font-size:12px; color:#475569; border-top:1px solid #e2e8f0; padding-top:14px;">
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
