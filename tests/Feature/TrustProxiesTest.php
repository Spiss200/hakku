<?php

namespace Tests\Feature;

use Tests\TestCase;

class TrustProxiesTest extends TestCase
{
    public function test_forwarded_https_headers_generate_https_urls(): void
    {
        $response = $this->withHeaders([
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'hakku.contoh.id',
            'X-Forwarded-Port' => '443',
            'X-Forwarded-For' => '203.0.113.10',
        ])->get('/');

        $response->assertOk();
        $this->assertTrue(request()->isSecure(), 'Request dengan X-Forwarded-Proto: https wajib terdeteksi secure.');
        $this->assertSame('https://hakku.contoh.id/login', route('login'));
        $this->assertSame('https://hakku.contoh.id/dashboard', url('/dashboard'));
    }
}
