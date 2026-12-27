<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;

final class AuditLogger
{
    /** @var array<int, string> */
    private const REDACTED_KEYS = [
        'password',
        'secret',
        'token',
        'recovery_code',
        'recovery_codes',
        'two_factor_secret',
        'authorization',
    ];

    /**
     * @param  array<string, mixed>  $context
     */
    public static function record(string $event, array $context = [], string $level = 'info'): void
    {
        $sanitized = self::sanitize($context);

        Log::log($level, "audit.{$event}", array_merge([
            'audit' => true,
            'event' => $event,
        ], $sanitized));
    }

    /**
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    private static function sanitize(array $data): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::REDACTED_KEYS, true)) {
                continue;
            }

            $result[$key] = is_array($value) ? self::sanitize($value) : $value;
        }

        return $result;
    }
}
