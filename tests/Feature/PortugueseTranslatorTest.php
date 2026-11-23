<?php

namespace Tests\Feature;

use App\Service\Translation\PortugueseTranslator;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PortugueseTranslatorTest extends TestCase
{
    public function test_it_translates_a_short_sentence(): void
    {
        Http::fake([
            'https://api.mymemory.translated.net/*' => Http::response([
                'responseStatus' => 200,
                'responseData' => ['translatedText' => 'Um caminho fica exposto.'],
            ]),
        ]);

        $this->assertSame(
            'Um caminho fica exposto.',
            app(PortugueseTranslator::class)->translate('A path is exposed.'),
        );
    }

    public function test_it_joins_chunks_of_a_long_paragraph(): void
    {
        Http::fakeSequence()
            ->push(['responseStatus' => 200, 'responseData' => ['translatedText' => 'Primeira.']])
            ->push(['responseStatus' => 200, 'responseData' => ['translatedText' => 'Segunda.']]);

        $text = str_repeat('a', 300).'. '.str_repeat('b', 300).'.';

        $this->assertGreaterThan(450, strlen($text));
        $this->assertSame('Primeira. Segunda.', app(PortugueseTranslator::class)->translate($text));
    }

    public function test_it_returns_null_when_the_quota_is_exhausted(): void
    {
        Http::fake([
            'https://api.mymemory.translated.net/*' => Http::response([
                'responseStatus' => 200,
                'responseData' => ['translatedText' => 'MYMEMORY WARNING: YOU USED ALL AVAILABLE FREE TRANSLATIONS'],
            ]),
        ]);

        $this->assertNull(app(PortugueseTranslator::class)->translate('A path is exposed.'));
    }
}
