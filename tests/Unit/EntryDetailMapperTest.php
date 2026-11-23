<?php

namespace Tests\Unit;

use App\Service\Cve\EntryDetailMapper;
use App\Service\Cve\LatestListEntry;
use PHPUnit\Framework\TestCase;

class EntryDetailMapperTest extends TestCase
{
    public function test_it_maps_score_kev_and_product_from_the_entry_json(): void
    {
        $detail = (new EntryDetailMapper)->map([
            'id' => 'CVE-2026-134804',
            'title' => 'Portainer authorization bypass',
            'url' => 'https://cve.now/CVE-2026-134804',
            'publishedAt' => '2026-11-22T21:22:31.892Z',
            'severity' => ['cvss' => 8.7],
            'exploitation' => ['kev' => ['added' => '2026-11-22']],
            'product' => ['full' => 'Portainer'],
        ], $this->fallback());

        $this->assertSame('CVE-2026-134804', $detail->id);
        $this->assertSame(8.7, $detail->cvss);
        $this->assertTrue($detail->kev);
        $this->assertSame('Portainer', $detail->productLabel);
        $this->assertSame('2026-11-22T21:22:31+00:00', $detail->publishedAt?->utc()->format('Y-m-d\TH:i:sP'));
        $this->assertStringContainsString('Portainer authorization bypass', $detail->excerpt);
        $this->assertSame('Portainer authorization bypass', $detail->narrative['title']);
        $this->assertSame('', $detail->narrative['summary']);
    }

    public function test_it_reads_the_english_narrative_used_by_the_modal(): void
    {
        $detail = (new EntryDetailMapper)->map([
            'title' => 'Plex path leak',
            'summary' => ['text' => 'A path is exposed.'],
            'originalDescription' => "Original\r\ntext.",
            'context' => [
                'impact' => ['text' => 'Files can be read.'],
                'fix' => ['workaround' => 'Upgrade Plex.', 'versions' => ['1.2.3']],
                'conditions' => [
                    ['text' => 'Plex 1.0 is affected.'],
                    ['text' => '   '],
                ],
            ],
        ], $this->fallback());

        $this->assertSame('A path is exposed.', $detail->narrative['summary']);
        $this->assertSame("Original\ntext.", $detail->narrative['description']);
        $this->assertSame('Files can be read.', $detail->narrative['impact']);
        $this->assertSame("Upgrade Plex.\n1.2.3", $detail->narrative['fix']);
        $this->assertSame(['Plex 1.0 is affected.'], $detail->narrative['conditions']);
    }

    public function test_it_falls_back_to_the_list_row_when_fields_are_missing(): void
    {
        $detail = (new EntryDetailMapper)->map([
            'scores' => [['cvss' => 5.0]],
            'exploitation' => ['kev' => null],
        ], $this->fallback());

        $this->assertSame('CVE-2026-134804', $detail->id);
        $this->assertSame(5.0, $detail->cvss);
        $this->assertFalse($detail->kev);
        $this->assertSame('github.com/portainer/portainer', $detail->productLabel);
        $this->assertNull($detail->publishedAt);
    }

    private function fallback(): LatestListEntry
    {
        return new LatestListEntry(
            id: 'CVE-2026-134804',
            url: 'https://cve.now/CVE-2026-134804',
            title: 'Portainer authorization bypass',
            cvss: 8.7,
            productLabel: 'github.com/portainer/portainer',
        );
    }
}
