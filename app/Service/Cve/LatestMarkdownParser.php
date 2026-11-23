<?php

namespace App\Service\Cve;

use Carbon\Carbon;

class LatestMarkdownParser
{
    public function parse(string $markdown): LatestPage
    {
        $entries = [];

        foreach (preg_split("/\R/", $markdown) ?: [] as $line) {
            $entry = $this->parseLine($line);

            if ($entry !== null) {
                $entries[] = $entry;
            }
        }

        $nextUrl = null;

        if (preg_match('/\[Next page\]\((https:\/\/cve\.now\/latest\.md\?[^)\s]+)\)/', $markdown, $matches) === 1) {
            $nextUrl = html_entity_decode($matches[1], ENT_QUOTES);
        }

        return new LatestPage($entries, $nextUrl, $this->cursorInstant($nextUrl));
    }

    private function parseLine(string $line): ?LatestListEntry
    {
        $pattern = '/^- \[(CVE-\d{4}-\d+)\]\((https:\/\/cve\.now\/[^)\s]+)\): (.+) \(CVSS (\d+(?:\.\d+)?), (.+)\)\s*$/';

        if (preg_match($pattern, trim($line), $matches) !== 1) {
            return null;
        }

        return new LatestListEntry(
            id: $matches[1],
            url: 'https://cve.now/'.$matches[1],
            title: trim($matches[3]),
            cvss: (float) $matches[4],
            productLabel: trim($matches[5]),
        );
    }

    private function cursorInstant(?string $nextUrl): ?Carbon
    {
        if ($nextUrl === null) {
            return null;
        }

        if (preg_match('/[?&]cursor=([^&\s)]+)/', $nextUrl, $matches) !== 1) {
            return null;
        }

        $cursor = rawurldecode($matches[1]);

        $decoded = base64_decode(strtr($cursor, '-_', '+/'), true);

        if ($decoded === false) {
            return null;
        }

        $payload = json_decode($decoded, true);

        if (! is_array($payload) || ! isset($payload[0]) || ! is_string($payload[0])) {
            return null;
        }

        return Carbon::parse($payload[0]);
    }
}
