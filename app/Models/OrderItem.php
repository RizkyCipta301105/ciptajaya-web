<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'product_id',
        'product_name',
        'product_sku',
        'pricing_type',
        'unit_label',
        'variant_name',
        'length',
        'width',
        'area',
        'finishing_snapshot',
        'qty',
        'notes',
        'unit_price',
        'finishing_total',
        'subtotal',
        'design_file_path',
        'design_file_name',
        'design_file_mime',
        'design_file_size',
        'design_page_count',
        'file_review_status',
        'file_review_note',
        'file_reviewed_at',
        'file_reviewed_by',
    ];

    public const FILE_APPROVED = 'approved';

    public const FILE_REVISION = 'revision';

    protected function casts(): array
    {
        return [
            'length' => 'float',
            'width' => 'float',
            'area' => 'float',
            'finishing_snapshot' => 'array',
            'qty' => 'integer',
            'unit_price' => 'integer',
            'finishing_total' => 'integer',
            'subtotal' => 'integer',
            'design_file_size' => 'integer',
            'design_page_count' => 'integer',
            'file_reviewed_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function hasDesignFile(): bool
    {
        return filled($this->design_file_path);
    }

    public function needsDesignFile(): bool
    {
        return (bool) ($this->product?->requires_design_file ?? true);
    }

    public function isFileApproved(): bool
    {
        return $this->file_review_status === self::FILE_APPROVED;
    }

    public function needsFileRevision(): bool
    {
        return $this->file_review_status === self::FILE_REVISION;
    }

    /**
     * File sudah diunggah tapi belum dicek toko.
     */
    public function isFileAwaitingReview(): bool
    {
        return $this->needsDesignFile() && $this->hasDesignFile() && $this->file_review_status === null;
    }

    /**
     * Siap dicetak: tidak butuh file, atau filenya sudah disetujui toko.
     */
    public function isReadyToPrint(): bool
    {
        return ! $this->needsDesignFile() || ($this->hasDesignFile() && $this->isFileApproved());
    }

    /**
     * Pelanggan boleh mengunggah file untuk item ini: belum ada file, minta revisi, atau belum dicek.
     */
    public function acceptsUpload(): bool
    {
        return $this->needsDesignFile() && ! $this->isFileApproved();
    }

    /**
     * Jumlah halaman PDF hasil hitungan server. Untuk print dokumen per lembar, dibandingkan dengan
     * jumlah lembar yang dipesan. Null kalau filenya bukan PDF atau halamannya tidak terbaca.
     */
    public function pdfPageSummary(): ?string
    {
        $pages = (int) $this->design_page_count;
        if ($pages < 1) {
            return null;
        }

        if (! $this->countsPdfPages()) {
            return "PDF {$pages} halaman";
        }

        $summary = "PDF {$pages} halaman, dipesan {$this->qty} {$this->unit_label}";

        return $this->qty % $pages === 0
            ? $summary.' ('.intdiv($this->qty, $pages).' rangkap)'
            : $summary;
    }

    /**
     * Print per lembar yang jumlah lembarnya bukan kelipatan jumlah halaman PDF: kemungkinan
     * pelanggan hanya mencetak sebagian halaman, jadi admin perlu membaca catatannya dulu.
     */
    public function pdfPagesMismatch(): bool
    {
        $pages = (int) $this->design_page_count;

        return $pages > 0 && $this->countsPdfPages() && $this->qty % $pages !== 0;
    }

    private function countsPdfPages(): bool
    {
        return (bool) ($this->product?->counts_pdf_pages ?? false);
    }

    /**
     * Item yang wajib punya file desain tapi belum diunggah. Barang ATK tidak butuh file.
     */
    public function isMissingDesignFile(): bool
    {
        return ($this->product?->requires_design_file ?? true) && ! $this->hasDesignFile();
    }
}
