<?php

namespace App\Service\Cve;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use DateTimeInterface;

class SyncWindow
{
    public function initial(?CarbonInterface $now = null): SyncWindowRange
    {
        $today = $this->today($now);

        return new SyncWindowRange(
            start: $today->copy()->subDays(29),
            end: $today->copy()->addDay(),
            days: 30,
        );
    }

    public function daily(?CarbonInterface $now = null): SyncWindowRange
    {
        $today = $this->today($now);

        return new SyncWindowRange(
            start: $today->copy()->subDay(),
            end: $today,
            days: 1,
        );
    }

    public function contains(DateTimeInterface $published, SyncWindowRange $range): bool
    {
        $at = Carbon::parse($published);

        return $at->greaterThanOrEqualTo($range->start) && $at->lessThan($range->end);
    }

    private function today(?CarbonInterface $now): Carbon
    {
        $moment = $now === null ? Carbon::now('Europe/Lisbon') : Carbon::parse($now)->timezone('Europe/Lisbon');

        return $moment->startOfDay();
    }
}
