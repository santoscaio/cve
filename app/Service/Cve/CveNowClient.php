<?php

namespace App\Service\Cve;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

class CveNowClient
{
    public const LATEST_URL = 'https://cve.now/latest.md';

    /**
     * @throws RequestException
     */
    public function latestPage(string $url): string
    {
        return Http::timeout(30)
            ->retry(3, 500)
            ->withUserAgent('CVE-Monitor')
            ->accept('text/markdown')
            ->get($url)
            ->throw()
            ->body();
    }

    /**
     * @return array<string, mixed>
     *
     * @throws RequestException
     */
    public function entry(string $cveId): array
    {
        $response = Http::timeout(30)
            ->retry(3, 500)
            ->withUserAgent('CVE-Monitor')
            ->acceptJson()
            ->get('https://cve.now/api/v1/entries/'.rawurlencode($cveId))
            ->throw()
            ->json();

        return is_array($response) ? $response : [];
    }
}
