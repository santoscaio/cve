<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\CveEntry;
use App\Models\Product;
use App\Models\SyncState;
use App\Service\Cve\CveSyncService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CveSyncServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-23 12:00:00', 'Europe/Lisbon'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_first_run_stores_matching_alerts_from_the_latest_feed(): void
    {
        Product::factory()->create([
            'name' => 'Portainer',
            'slug' => 'portainer',
            'terms' => ['portainer'],
            'active' => true,
        ]);
        Product::factory()->create([
            'name' => 'PHP',
            'slug' => 'php',
            'tech' => 'php',
            'terms' => ['php'],
            'active' => true,
        ]);

        $this->fakeFeed(null);

        $report = app(CveSyncService::class)->sync();

        $this->assertFalse($report->skipped);
        $this->assertSame(30, $report->days);
        $this->assertSame(2, $report->alertsCreated);
        $this->assertSame(2, Alert::query()->count());
        $this->assertNotNull(SyncState::current()->bootstrapped_at);
        $this->assertTrue(Alert::query()->whereHas('cveEntry', fn ($query) => $query->where('kev', true))->exists());
        $this->assertSame(
            'Readable summary',
            CveEntry::query()->where('cve_id', 'CVE-2026-134804')->firstOrFail()->narrative['en']['summary'],
        );
        $this->assertTrue(CveEntry::query()->where('cve_id', 'CVE-2026-134804')->firstOrFail()->narrative['fetched']);
    }

    public function test_a_second_run_does_not_duplicate_alerts(): void
    {
        Product::factory()->create([
            'name' => 'Portainer',
            'slug' => 'portainer',
            'terms' => ['portainer'],
        ]);
        $this->fakeFeed(null);

        $sync = app(CveSyncService::class);
        $sync->sync();
        $again = $sync->sync();

        $this->assertSame(1, $again->days);
        $this->assertSame(0, $again->alertsCreated);
        $this->assertSame(1, Alert::query()->count());
    }

    public function test_it_stops_when_the_next_cursor_is_older_than_the_window(): void
    {
        Product::factory()->create([
            'name' => 'Portainer',
            'slug' => 'portainer',
            'terms' => ['portainer'],
        ]);

        $cursor = base64_encode(json_encode(['2026-09-01T00:00:00.000Z', 'CVE-2026-1']));
        $requestedNext = false;

        Http::fake(function ($request) use ($cursor, &$requestedNext) {
            if (str_contains($request->url(), 'cursor=')) {
                $requestedNext = true;

                return Http::response('unused');
            }

            if (str_contains($request->url(), '/api/v1/entries/')) {
                return Http::response($this->entryJson('CVE-2026-134804', '2026-11-22T21:22:31.892Z', true));
            }

            return Http::response($this->page($cursor));
        });

        app(CveSyncService::class)->sync();

        $this->assertFalse($requestedNext);
        $this->assertSame(1, Alert::query()->count());
    }

    public function test_entries_outside_the_window_are_ignored(): void
    {
        Product::factory()->create([
            'name' => 'Portainer',
            'slug' => 'portainer',
            'terms' => ['portainer'],
        ]);
        $this->fakeFeed('2026-01-01T00:00:00.000Z');

        $report = app(CveSyncService::class)->sync();

        $this->assertSame(0, $report->alertsCreated);
        $this->assertSame(0, Alert::query()->count());
    }

    public function test_backfill_reads_thirty_days_for_one_product_without_moving_the_global_sync(): void
    {
        $product = Product::factory()->create([
            'name' => 'Portainer',
            'slug' => 'portainer',
            'terms' => ['portainer'],
            'active' => true,
            'backfill_status' => 'pending',
        ]);
        Product::factory()->create([
            'name' => 'PHP',
            'slug' => 'php',
            'tech' => 'php',
            'terms' => ['php'],
            'active' => true,
        ]);
        $this->fakeFeed(null);

        $report = app(CveSyncService::class)->backfill($product);

        $this->assertFalse($report->skipped);
        $this->assertSame(30, $report->days);
        $this->assertSame(1, $report->alertsCreated);
        $this->assertSame(1, Alert::query()->count());
        $this->assertSame('done', $product->fresh()->backfill_status);
        $this->assertNull(SyncState::query()->first());
    }

    public function test_backfill_marks_the_product_as_searching_before_the_feed_is_read(): void
    {
        $product = Product::factory()->create([
            'name' => 'Stirling',
            'slug' => 'stirling',
            'terms' => ['stirling'],
            'active' => true,
            'backfill_status' => 'pending',
        ]);
        $statusDuringSearch = null;

        Http::fake(function () use ($product, &$statusDuringSearch) {
            $statusDuringSearch ??= $product->fresh()->backfill_status;

            return Http::response($this->page(null));
        });

        app(CveSyncService::class)->backfill($product);

        $this->assertSame('running', $statusDuringSearch);
        $this->assertSame('done', $product->fresh()->backfill_status);
    }

    public function test_backfill_skips_an_inactive_product(): void
    {
        $product = Product::factory()->create([
            'name' => 'Portainer',
            'slug' => 'portainer',
            'terms' => ['portainer'],
            'active' => false,
            'backfill_status' => 'pending',
        ]);

        $report = app(CveSyncService::class)->backfill($product);

        $this->assertTrue($report->skipped);
        $this->assertSame(0, Alert::query()->count());
        $this->assertNull($product->fresh()->backfill_status);
    }

    public function test_wordpress_text_is_not_stored_on_the_php_product(): void
    {
        Product::factory()->create([
            'name' => 'PHP',
            'slug' => 'php',
            'tech' => 'php',
            'terms' => ['php'],
            'excludes' => ['wordpress'],
            'active' => true,
        ]);

        Http::fake(function ($request) {
            if (str_contains($request->url(), '/api/v1/entries/CVE-2026-1')) {
                return Http::response([
                    'id' => 'CVE-2026-1',
                    'title' => 'PHP object injection in a plugin',
                    'publishedAt' => '2026-11-22T10:00:00.000Z',
                    'summary' => ['text' => 'The WordPress plugin deserializes input.'],
                    'severity' => ['cvss' => 8.1],
                    'exploitation' => ['kev' => null],
                    'product' => ['full' => 'Rank Math'],
                ]);
            }

            if (str_contains($request->url(), '/api/v1/entries/CVE-2026-2')) {
                return Http::response([
                    'id' => 'CVE-2026-2',
                    'title' => 'Use after free in PHP 8.3',
                    'publishedAt' => '2026-11-22T11:00:00.000Z',
                    'summary' => ['text' => 'The interpreter crashes.'],
                    'severity' => ['cvss' => 7.5],
                    'exploitation' => ['kev' => null],
                    'product' => ['full' => 'PHP'],
                ]);
            }

            return Http::response(<<<'MD'
            - [CVE-2026-1](https://cve.now/CVE-2026-1.md): PHP object injection in a plugin (CVSS 8.1, Rank Math)
            - [CVE-2026-2](https://cve.now/CVE-2026-2.md): Use after free in PHP 8.3 (CVSS 7.5, PHP)
            MD);
        });

        $report = app(CveSyncService::class)->sync();

        $this->assertSame(1, $report->alertsCreated);
        $this->assertSame(['CVE-2026-2'], Alert::query()->with('cveEntry')->get()->map(fn (Alert $alert) => $alert->cveEntry->cve_id)->all());
    }

    public function test_purge_removes_existing_wordpress_alerts_from_php(): void
    {
        $product = Product::factory()->create([
            'name' => 'PHP',
            'slug' => 'php',
            'tech' => 'php',
            'terms' => ['php'],
            'excludes' => ['wordpress'],
        ]);
        $plugin = CveEntry::factory()->create([
            'title' => 'WordPress plugin PHP object injection',
            'product_label' => 'Some Plugin',
        ]);
        $hidden = CveEntry::factory()->create([
            'title' => 'Rank Math PHP object injection',
            'product_label' => 'Rank Math SEO',
            'narrative' => ['en' => ['summary' => 'The WordPress plugin is affected.']],
        ]);
        $core = CveEntry::factory()->create([
            'title' => 'Use after free in PHP 8.3',
            'product_label' => 'PHP',
            'narrative' => ['en' => ['summary' => 'The interpreter crashes.']],
        ]);

        foreach ([$plugin, $hidden, $core] as $entry) {
            Alert::factory()->create([
                'product_id' => $product->id,
                'cve_entry_id' => $entry->id,
                'matched_term' => 'php',
                'alert_on' => '2026-11-22',
            ]);
        }

        $this->assertSame(2, app(CveSyncService::class)->purgeExcluded());
        $this->assertSame([$core->id], Alert::query()->pluck('cve_entry_id')->all());
    }

    public function test_if_needed_skips_after_the_bootstrap(): void
    {
        SyncState::query()->create(['bootstrapped_at' => now()]);
        $called = false;
        Http::fake(function () use (&$called) {
            $called = true;

            return Http::response('');
        });

        $report = app(CveSyncService::class)->sync(onlyIfUnbootstrapped: true);

        $this->assertTrue($report->skipped);
        $this->assertFalse($called);
    }

    private function fakeFeed(?string $publishedAt): void
    {
        Http::fake(function ($request) use ($publishedAt) {
            if (str_contains($request->url(), '/api/v1/entries/CVE-2026-134804')) {
                return Http::response($this->entryJson('CVE-2026-134804', $publishedAt ?? '2026-11-22T21:22:31.892Z', true));
            }

            if (str_contains($request->url(), '/api/v1/entries/CVE-2026-100001')) {
                return Http::response($this->entryJson('CVE-2026-100001', $publishedAt ?? '2026-11-22T10:00:00.000Z', false));
            }

            return Http::response($this->page(null));
        });
    }

    private function page(?string $cursor): string
    {
        $next = '';

        if ($cursor !== null) {
            $next = "\n\n[Next page](https://cve.now/latest.md?cursor={$cursor})";
        }

        return <<<MD
        - [CVE-2026-134804](https://cve.now/CVE-2026-134804.md): Portainer authorization bypass (CVSS 8.7, github.com/portainer/portainer)
        - [CVE-2026-100001](https://cve.now/CVE-2026-100001.md): PHP input validation bypass (CVSS 7.5, PHP)
        - [CVE-2026-100002](https://cve.now/CVE-2026-100002.md): Example issue in another product (CVSS 3.1, Example)
        {$next}
        MD;
    }

    /**
     * @return array<string, mixed>
     */
    private function entryJson(string $id, string $publishedAt, bool $kev): array
    {
        return [
            'id' => $id,
            'title' => $id.' title',
            'url' => 'https://cve.now/'.$id,
            'publishedAt' => $publishedAt,
            'summary' => ['text' => 'Readable summary'],
            'severity' => ['cvss' => 8.7],
            'exploitation' => ['kev' => $kev ? ['added' => $publishedAt] : null],
            'product' => ['full' => 'Product'],
        ];
    }
}
