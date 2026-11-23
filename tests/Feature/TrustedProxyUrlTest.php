<?php

namespace Tests\Feature;

use Tests\TestCase;

class TrustedProxyUrlTest extends TestCase
{
    public function test_forwarded_https_requests_generate_secure_urls(): void
    {
        $response = $this->withHeader('X-Forwarded-Proto', 'https')
            ->get('http://cve.santoscaio.com/login');

        $response->assertOk();
        $response->assertSee('action="https://cve.santoscaio.com/login"', false);
        $response->assertDontSee('action="http://', false);
    }

    public function test_direct_http_requests_keep_http_urls(): void
    {
        $response = $this->get('http://localhost/login');

        $response->assertOk();
        $response->assertSee('action="http://localhost/login"', false);
    }
}
