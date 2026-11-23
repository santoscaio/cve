<?php

namespace App\Service\Cve;

final class SyncReport
{
    public function __construct(
        public readonly bool $skipped,
        public readonly int $days,
        public readonly int $pages,
        public readonly int $scanned,
        public readonly int $alertsCreated,
    ) {}
}
