<?php

namespace App\Services\Reports;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Periode laporan dalam tanggal WIB, dari awal hari pertama sampai akhir hari terakhir.
 */
final class ReportPeriod
{
    public const TIMEZONE = 'Asia/Jakarta';

    public const TODAY = 'hari-ini';

    public const LAST_7_DAYS = '7-hari';

    public const THIS_MONTH = 'bulan-ini';

    public const CUSTOM = 'rentang';

    public const DEFAULT = self::THIS_MONTH;

    public const MAX_CUSTOM_DAYS = 366;

    private function __construct(
        public readonly string $key,
        public readonly CarbonImmutable $start,
        public readonly CarbonImmutable $end,
    ) {}

    /**
     * @return array<string, string>
     */
    public static function presetLabels(): array
    {
        return [
            self::TODAY => 'Hari ini',
            self::LAST_7_DAYS => '7 hari terakhir',
            self::THIS_MONTH => 'Bulan ini',
        ];
    }

    public static function resolve(string $key, ?string $from = null, ?string $until = null): self
    {
        $today = CarbonImmutable::now(self::TIMEZONE)->startOfDay();

        return match ($key) {
            self::TODAY => new self($key, $today, $today->endOfDay()),
            self::LAST_7_DAYS => new self($key, $today->subDays(6), $today->endOfDay()),
            self::THIS_MONTH => new self($key, $today->startOfMonth(), $today->endOfDay()),
            self::CUSTOM => new self(
                $key,
                CarbonImmutable::createFromFormat('!Y-m-d', (string) $from, self::TIMEZONE),
                CarbonImmutable::createFromFormat('!Y-m-d', (string) $until, self::TIMEZONE)->endOfDay(),
            ),
            default => throw new InvalidArgumentException("Periode laporan tidak dikenal: {$key}"),
        };
    }

    public function startUtc(): CarbonImmutable
    {
        return $this->start->utc();
    }

    public function endUtc(): CarbonImmutable
    {
        return $this->end->utc();
    }

    public function isCustom(): bool
    {
        return $this->key === self::CUSTOM;
    }

    public function isSingleDay(): bool
    {
        return $this->start->isSameDay($this->end);
    }

    public function label(): string
    {
        if ($this->isSingleDay()) {
            return $this->start->translatedFormat('j F Y');
        }

        $startFormat = $this->start->isSameYear($this->end) ? 'j F' : 'j F Y';

        return $this->start->translatedFormat($startFormat).' sampai '.$this->end->translatedFormat('j F Y');
    }

    /**
     * @return array<string, string>
     */
    public function query(): array
    {
        if (! $this->isCustom()) {
            return ['periode' => $this->key];
        }

        return [
            'periode' => $this->key,
            'dari' => $this->start->toDateString(),
            'sampai' => $this->end->toDateString(),
        ];
    }
}
