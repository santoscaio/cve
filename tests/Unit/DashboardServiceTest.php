<?php

namespace Tests\Unit;

use App\Models\Alert;
use App\Models\SyncState;
use App\Service\Dashboard\DashboardService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_builds_thirty_days_and_keeps_products_without_alerts(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-23 08:00:00', 'Europe/Lisbon'));
        SyncState::query()->create(['last_run_at' => Carbon::parse('2026-11-23 07:00:00', 'Europe/Lisbon')]);
        $withAlert = \App\Models\Product::factory()->create(['name' => 'PHP', 'slug' => 'php']);
        \App\Models\Product::factory()->create(['name' => 'Plex', 'slug' => 'plex']);
        Alert::factory()->create([
            'product_id' => $withAlert->id,
            'alert_on' => '2026-11-01',
        ]);
        Alert::factory()->create([
            'product_id' => $withAlert->id,
            'alert_on' => '2026-09-01',
        ]);

        $matrix = app(DashboardService::class)->matrix();

        $this->assertCount(30, $matrix['days']);
        $this->assertSame('2026-10-25', $matrix['days'][0]);
        $this->assertSame('2026-11-23', $matrix['days'][29]);
        $this->assertCount(2, $matrix['rows']);
        $php = collect($matrix['rows'])->first(fn (array $row): bool => $row['product']->slug === 'php');
        $this->assertSame(1, $php['total']);
        $this->assertSame(0, collect($matrix['rows'])->first(fn (array $row): bool => $row['product']->slug === 'plex')['total']);
        $this->assertNotNull($matrix['last_run_at']);

        Carbon::setTestNow();
    }
}
