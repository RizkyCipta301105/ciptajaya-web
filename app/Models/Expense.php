<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\ExpenseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    /** @use HasFactory<ExpenseFactory> */
    use HasFactory;

    public const CATEGORY_MATERIAL = 'bahan';

    public const CATEGORY_ELECTRICITY = 'listrik';

    public const CATEGORY_MAINTENANCE = 'perawatan_mesin';

    public const CATEGORY_BANNER_PARTNER = 'mitra_spanduk';

    public const CATEGORY_OTHER = 'lainnya';

    protected $fillable = [
        'spent_on',
        'category',
        'amount',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'spent_on' => 'date',
            'amount' => 'integer',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function categoryLabels(): array
    {
        return [
            self::CATEGORY_MATERIAL => 'Bahan',
            self::CATEGORY_ELECTRICITY => 'Listrik',
            self::CATEGORY_MAINTENANCE => 'Perawatan mesin',
            self::CATEGORY_BANNER_PARTNER => 'Mitra spanduk',
            self::CATEGORY_OTHER => 'Lainnya',
        ];
    }

    public function categoryLabel(): string
    {
        return self::categoryLabels()[$this->category] ?? $this->category;
    }

    /**
     * Pengeluaran dengan tanggal di antara dua tanggal (inklusif).
     * Batas akhir memakai 23:59:59 karena SQLite menyimpan kolom date beserta jamnya.
     *
     * @param  Builder<Expense>  $query
     */
    public function scopeSpentBetween(Builder $query, CarbonInterface $from, CarbonInterface $until): void
    {
        $query->whereBetween('spent_on', [$from->toDateString(), $until->toDateString().' 23:59:59']);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
