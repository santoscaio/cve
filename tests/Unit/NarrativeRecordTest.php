<?php

namespace Tests\Unit;

use App\Service\Cve\NarrativeRecord;
use PHPUnit\Framework\TestCase;

class NarrativeRecordTest extends TestCase
{
    public function test_it_keeps_a_portuguese_translation_when_the_english_text_is_unchanged(): void
    {
        $english = $this->english('Plex path leak');

        $merged = (new NarrativeRecord)->merge([
            'fetched' => true,
            'en' => $english,
            'pt' => ['title' => 'Fuga de caminho no Plex'],
        ], $english);

        $this->assertSame(['title' => 'Fuga de caminho no Plex'], $merged['pt']);
        $this->assertTrue($merged['fetched']);
    }

    public function test_it_drops_the_translation_when_the_english_text_changes(): void
    {
        $merged = (new NarrativeRecord)->merge([
            'fetched' => true,
            'en' => $this->english('Old title'),
            'pt' => ['title' => 'Título antigo'],
        ], $this->english('New title'));

        $this->assertArrayNotHasKey('pt', $merged);
        $this->assertSame('New title', $merged['en']['title']);
    }

    /**
     * @return array{title: string, summary: string, description: string, impact: string, fix: string, conditions: list<string>}
     */
    private function english(string $title): array
    {
        return [
            'title' => $title,
            'summary' => 'A path is exposed.',
            'description' => '',
            'impact' => '',
            'fix' => '',
            'conditions' => [],
        ];
    }
}
