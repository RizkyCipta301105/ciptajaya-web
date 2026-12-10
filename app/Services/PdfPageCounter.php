<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Smalot\PdfParser\Parser;
use Throwable;

/**
 * Menghitung jumlah halaman file PDF pelanggan di server, supaya admin punya angka yang bisa
 * dicocokkan dengan jumlah lembar yang dipesan. Hitungan di browser hanya untuk mengisi form.
 */
class PdfPageCounter
{
    /**
     * Parser membaca seluruh isi PDF ke memori, jadi file yang lebih besar dari ini tidak dihitung
     * di server. Admin tetap bisa membuka filenya sendiri.
     */
    public const MAX_BYTES = 20 * 1024 * 1024;

    public function countUploadedFile(UploadedFile $file): ?int
    {
        if (! self::isPdf($file->getClientOriginalName(), $file->getMimeType())) {
            return null;
        }

        return $this->countPath((string) $file->getRealPath());
    }

    public function countPath(string $absolutePath): ?int
    {
        if (! is_file($absolutePath) || filesize($absolutePath) > self::MAX_BYTES) {
            return null;
        }

        try {
            $pages = count((new Parser)->parseFile($absolutePath)->getPages());
        } catch (Throwable) {
            return null;
        }

        return $pages > 0 ? $pages : null;
    }

    public static function isPdf(?string $fileName, ?string $mime): bool
    {
        return $mime === 'application/pdf'
            || strtolower(pathinfo((string) $fileName, PATHINFO_EXTENSION)) === 'pdf';
    }
}
