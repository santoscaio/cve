<?php

namespace Tests\Feature;

use App\Service\Cve\CveNowClient;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CveNowClientTest extends TestCase
{
    public function test_it_reads_the_latest_markdown_and_one_entry(): void
    {
        Http::fake([
            'https://cve.now/latest.md' => Http::response("# Latest\n"),
            'https://cve.now/api/v1/entries/CVE-2026-1' => Http::response(['id' => 'CVE-2026-1']),
        ]);

        $client = new CveNowClient;

        $this->assertStringContainsString('Latest', $client->latestPage(CveNowClient::LATEST_URL));
        $this->assertSame('CVE-2026-1', $client->entry('CVE-2026-1')['id']);
    }
}
