<?php

namespace Tests\Unit;

use App\Service\Cve\LatestMarkdownParser;
use PHPUnit\Framework\TestCase;

class LatestMarkdownParserTest extends TestCase
{
    public function test_it_reads_entries_and_the_next_page_cursor(): void
    {
        $cursor = base64_encode(json_encode(['2026-11-22T21:22:08.855Z', 'CVE-2026-134818']));
        $markdown = <<<MD
        # cve.now: Latest

        - [CVE-2026-134804](https://cve.now/CVE-2026-134804.md): Portainer authorization bypass (CVSS 8.7, github.com/portainer/portainer)
        - not a cve line

        [Next page](https://cve.now/latest.md?cursor={$cursor})
        MD;

        $page = (new LatestMarkdownParser)->parse($markdown);

        $this->assertCount(1, $page->entries);
        $this->assertSame('CVE-2026-134804', $page->entries[0]->id);
        $this->assertSame('https://cve.now/CVE-2026-134804', $page->entries[0]->url);
        $this->assertSame('Portainer authorization bypass', $page->entries[0]->title);
        $this->assertSame(8.7, $page->entries[0]->cvss);
        $this->assertSame('github.com/portainer/portainer', $page->entries[0]->productLabel);
        $this->assertSame('https://cve.now/latest.md?cursor='.$cursor, $page->nextUrl);
        $this->assertSame('2026-11-22T21:22:08+00:00', $page->cursorAt?->utc()->format('Y-m-d\TH:i:sP'));
    }

    public function test_it_returns_no_cursor_on_the_last_page(): void
    {
        $page = (new LatestMarkdownParser)->parse("- [CVE-2024-1](https://cve.now/CVE-2024-1.md): Old issue (CVSS 5, Something)\n");

        $this->assertNull($page->nextUrl);
        $this->assertNull($page->cursorAt);
    }
}
