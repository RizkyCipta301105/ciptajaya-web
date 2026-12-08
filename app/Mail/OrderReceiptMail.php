<?php

namespace App\Mail;

use App\Models\Order;
use App\Models\Setting;
use App\Services\ReceiptService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderReceiptMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Order $order,
    ) {}

    public function envelope(): Envelope
    {
        $siteName = Setting::getValue('site_name', 'Cipta Jaya Printing');

        return new Envelope(
            subject: "Bukti Pembayaran {$this->order->order_number} - {$siteName}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.order-receipt',
            with: app(ReceiptService::class)->buildViewData($this->order),
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [
            Attachment::fromData(
                fn (): string => app(ReceiptService::class)->renderPdfOutput($this->order),
                "Receipt-{$this->order->order_number}.pdf",
            )->withMime('application/pdf'),
        ];
    }
}
