<?php

namespace Tests\Feature;

use Tests\TestCase;

class TrustedProxyTest extends TestCase
{
    public function test_trusted_proxy_headers_resolve_https_requests(): void
    {
        $response = $this->get('/up', [
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'petmarket.grapplecore.my.id',
            'X-Forwarded-Port' => '443',
        ]);

        $response->assertOk();
        $this->assertTrue(request()->isSecure());
        $this->assertSame('petmarket.grapplecore.my.id', request()->getHost());
    }
}
