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

    /**
     * Last 10 Lisbon days, including today, for a product that was just registered.
     */
    public function registration(?CarbonInterface $now = null): SyncWindowRange
    {
        $today = $this->today($now);

        return new SyncWindowRange(
            start: $today->copy()->subDays(9),
            end: $today->copy()->addDay(),
            days: 10,
        );
    }

    /**
     * Yesterday and today in Lisbon. The hourly run still catches a CVE
     * published after the last run of the previous day.
     */
    public function hourly(?CarbonInterface $now = null): SyncWindowRange
    {
        $today = $this->today($now);

        return new SyncWindowRange(
            start: $today->copy()->subDay(),
            end: $today->copy()->addDay(),
            days: 2,
        );
    }

    public function contains(DateTimeInterface $published, SyncWindowRange $range): bool
    {
        $at = Carbon::parse($published);

        return $at->greaterThanOrEqualTo($range->start) && $at->lessThan($range->end);
    }

    private function today(?CarbonInterface $now): Carbon
    {
        $moment = $now === null ? Carbon::now(config('app.timezone')) : Carbon::parse($now)->timezone(config('app.timezone'));

        return $moment->startOfDay();
    }
}
