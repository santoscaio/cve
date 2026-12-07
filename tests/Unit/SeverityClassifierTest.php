<?php

namespace Tests\Unit;

use App\Service\Alerts\SeverityClassifier;
use PHPUnit\Framework\TestCase;

class SeverityClassifierTest extends TestCase
{
    private SeverityClassifier $classifier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->classifier = new SeverityClassifier;
    }

    public function test_it_maps_cvss_scores_to_named_levels(): void
    {
        $this->assertSame('critical', $this->classifier->classify(9.0)['key']);
        $this->assertSame('Critical', $this->classifier->classify(10)['label']);
        $this->assertSame('high', $this->classifier->classify(8.7)['key']);
        $this->assertSame('High', $this->classifier->classify('7.0')['label']);
        $this->assertSame('medium', $this->classifier->classify(4)['key']);
        $this->assertSame('low', $this->classifier->classify(0.1)['key']);
        $this->assertSame('none', $this->classifier->classify(0)['key']);
        $this->assertSame('unknown', $this->classifier->classify(null)['key']);
    }

    public function test_it_counts_each_band(): void
    {
        $summary = $this->classifier->summarize([9.8, 8.1, 8.2, null]);

        $this->assertSame(1, $summary['critical']);
        $this->assertSame(2, $summary['high']);
        $this->assertSame(1, $summary['unknown']);
        $this->assertSame(0, $summary['low']);
    }
}
