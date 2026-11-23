<?php

namespace App\Service\Cve;

final class LatestListEntry
{
    public function __construct(
        public readonly string $id,
        public readonly string $url,
        public readonly string $title,
        public readonly ?float $cvss,
        public readonly string $productLabel,
    ) {}
}
