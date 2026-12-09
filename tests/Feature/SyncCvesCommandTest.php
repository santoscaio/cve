<?php

namespace Tests\Feature;

use App\Models\CveEntry;
use App\Models\Product;
use App\Models\SyncState;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schedule;
use Tests\TestCase;

class SyncCvesCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_sync_runs_every_hour_in_lisbon(): void
    {
        $event = collect(Schedule::events())
            ->first(fn ($event): bool => str_contains((string) $event->command, 'cve:sync'));

        $this->assertNotNull($event);
        $this->assertSame('0 * * * *', $event->expression);
        $this->assertSame(config('app.timezone'), $event->timezone);
    }

    public function test_the_command_reports_a_finished_import(): void
    {
        Product::factory()->create([
            'name' => 'Plex',
            'slug' => 'plex',
            'terms' => ['plex'],
        ]);

        Http::fake([
            'https://cve.now/latest.md' => Http::response(
                "- [CVE-2026-200001](https://cve.now/CVE-2026-200001.md): Plex media leak (CVSS 6.1, Plex)\n"
            ),
            'https://cve.now/api/v1/entries/CVE-2026-200001' => Http::response([
                'id' => 'CVE-2026-200001',
                'title' => 'Plex media leak',
                'url' => 'https://cve.now/CVE-2026-200001',
                'publishedAt' => now()->utc()->toIso8601String(),
                'severity' => ['cvss' => 6.1],
                'exploitation' => ['kev' => null],
                'product' => ['full' => 'Plex'],
            ]),
        ]);

        $this->artisan('cve:sync')
            ->expectsOutputToContain('Window d-30')
            ->assertSuccessful();
    }

    public function test_if_needed_still_imports_missing_entry_text(): void
    {
        SyncState::query()->create(['bootstrapped_at' => now()]);
        CveEntry::factory()->create([
            'cve_id' => 'CVE-2026-200099',
            'title' => 'Plex leak',
            'narrative' => null,
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'https://cve.now/api/v1/entries/CVE-2026-200099' => Http::response([
                'summary' => ['text' => 'A Plex path is exposed.'],
            ]),
        ]);

        $this->artisan('cve:sync', ['--if-needed' => true])
            ->expectsOutputToContain('Initial import already finished.')
            ->expectsOutputToContain('Imported texts: 1.')
            ->assertSuccessful();

        $entry = CveEntry::query()->where('cve_id', 'CVE-2026-200099')->firstOrFail();
        $this->assertSame('A Plex path is exposed.', $entry->narrative['en']['summary']);
        $this->assertTrue($entry->narrative['fetched']);
    }
}
