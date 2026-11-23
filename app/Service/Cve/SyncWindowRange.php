<?php

namespace App\Service\Cve;

use Carbon\CarbonInterface;

final class SyncWindowRange
{
    public function __construct(
        public readonly CarbonInterface $start,
        public readonly CarbonInterface $end,
        public readonly int $days,
    ) {}
}
