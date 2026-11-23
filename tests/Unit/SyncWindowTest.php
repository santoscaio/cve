<?php

namespace Tests\Unit;

use App\Service\Cve\SyncWindow;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class SyncWindowTest extends TestCase
{
    public function test_initial_window_covers_thirty_lisbon_days_including_today(): void
    {
        $now = Carbon::parse('2026-11-23 12:30:00', 'Europe/Lisbon');
        $range = (new SyncWindow)->initial($now);

        $this->assertSame(30, $range->days);
        $this->assertSame('2026-10-25 00:00:00', $range->start->format('Y-m-d H:i:s'));
        $this->assertSame('2026-11-24 00:00:00', $range->end->format('Y-m-d H:i:s'));
        $this->assertTrue((new SyncWindow)->contains(Carbon::parse('2026-10-25 00:30:00', 'Europe/Lisbon'), $range));
        $this->assertFalse((new SyncWindow)->contains(Carbon::parse('2026-10-24 23:00:00', 'Europe/Lisbon'), $range));
    }

    public function test_daily_window_is_yesterday_in_lisbon(): void
    {
        $now = Carbon::parse('2026-11-23 06:00:00', 'Europe/Lisbon');
        $range = (new SyncWindow)->daily($now);

        $this->assertSame(1, $range->days);
        $this->assertTrue((new SyncWindow)->contains(Carbon::parse('2026-11-22 23:15:00', 'Europe/Lisbon'), $range));
        $this->assertFalse((new SyncWindow)->contains(Carbon::parse('2026-11-23 00:05:00', 'Europe/Lisbon'), $range));
    }
}
