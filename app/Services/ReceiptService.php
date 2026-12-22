<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class ReceiptService
{
    /**
     * Prepare view data for receipt email and PDF rendering.
     *
     * @return array<string, mixed>
     */
    public function buildViewData(Order $order): array
    {
        $order->loadMissing(['user', 'items', 'branch']);
        $settings = Setting::pluck('value', 'key')->all();

        $siteLogo = isset($settings['site_logo']) ? trim((string) $settings['site_logo']) : '';
        $logoUrl = $siteLogo !== '' ? url($siteLogo) : null;
        $logoDataUri = $this->resolveLogoDataUri($siteLogo);

        return [
            'order' => $order,
            'settings' => $settings,
            'siteName' => (string) ($settings['site_name'] ?? 'Cipta Jaya Printing'),
            'logoUrl' => $logoUrl,
            'logoDataUri' => $logoDataUri,
        ];
    }

    public function renderPdfOutput(Order $order): string
    {
        return Pdf::loadView('pdf.order-receipt', $this->buildViewData($order))
            ->setPaper('a4')
            ->output();
    }

    public function downloadPdf(Order $order): Response
    {
        return Pdf::loadView('pdf.order-receipt', $this->buildViewData($order))
            ->setPaper('a4')
            ->download("Receipt-{$order->order_number}.pdf");
    }

    public function streamPdf(Order $order): Response
    {
        return Pdf::loadView('pdf.order-receipt', $this->buildViewData($order))
            ->setPaper('a4')
            ->stream("Nota-{$order->order_number}.pdf");
    }

    private function resolveLogoDataUri(string $siteLogo): ?string
    {
        if ($siteLogo === '' || ! str_starts_with($siteLogo, '/storage/')) {
            return null;
        }

        $relative = substr($siteLogo, strlen('/storage/'));
        if (! Storage::disk('public')->exists($relative)) {
            return null;
        }

        $bytes = Storage::disk('public')->get($relative);
        $ext = strtolower(pathinfo($relative, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'svg' => 'image/svg+xml',
            default => 'image/png',
        };

        return 'data:'.$mime.';base64,'.base64_encode($bytes);
    }
}
