<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;

/**
 * Membaca daftar proxy dari config saat permintaan masuk (bukan saat aplikasi disiapkan),
 * supaya nilai TRUSTED_PROXIES di .env benar-benar terpakai.
 */
class TrustProxies extends Middleware
{
    protected function proxies()
    {
        $configured = trim((string) config('app.trusted_proxies', ''));

        if ($configured === '') {
            return parent::proxies();
        }

        return $configured === '*' ? '*' : array_map('trim', explode(',', $configured));
    }
}
