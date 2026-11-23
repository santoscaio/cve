<?php

namespace App\Service\Cve;

use Carbon\CarbonInterface;

final class LatestPage
{
    /**
     * @param  list<LatestListEntry>  $entries
     */
    public function __construct(
        public readonly array $entries,
        public readonly ?string $nextUrl,
        public readonly ?CarbonInterface $cursorAt,
    ) {}
}
