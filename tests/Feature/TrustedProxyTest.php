<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Header X-Forwarded-* hanya dipakai kalau TRUSTED_PROXIES diisi (misalnya saat demo lewat tunnel).
 */
class TrustedProxyTest extends TestCase
{
    use RefreshDatabase;

    private array $forwarded = [
        'X-Forwarded-Proto' => 'https',
        'X-Forwarded-Host' => 'demo.trycloudflare.com',
        'X-Forwarded-Port' => '443',
    ];

    public function test_forwarded_headers_are_ignored_by_default(): void
    {
        config()->set('app.trusted_proxies', '');

        $this->withHeaders($this->forwarded)
            ->get('/login')
            ->assertOk()
            ->assertDontSee('https://demo.trycloudflare.com', false);
    }

    public function test_links_follow_the_tunnel_address_when_proxies_are_trusted(): void
    {
        config()->set('app.trusted_proxies', '*');

        $this->withHeaders($this->forwarded)
            ->get('/login')
            ->assertOk()
            ->assertSee('action="https://demo.trycloudflare.com/login"', false);
    }
}
