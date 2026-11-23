<?php

namespace App\Service\Cve;

use Carbon\CarbonInterface;

final class CveDetail
{
    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly string $url,
        public readonly ?float $cvss,
        public readonly bool $kev,
        public readonly ?CarbonInterface $publishedAt,
        public readonly string $productLabel,
        public readonly string $excerpt,
        /** @var array{title: string, summary: string, description: string, impact: string, fix: string, conditions: list<string>} */
        public readonly array $narrative,
    ) {}
}
