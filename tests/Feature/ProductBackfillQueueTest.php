<?php

namespace Tests\Feature;

use App\Jobs\BackfillProductAlerts;
use App\Models\Product;
use App\Models\User;
use App\Service\Cve\StaleBackfillLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schedule;
use RuntimeException;
use Tests\TestCase;

class ProductBackfillQueueTest extends TestCase
{
    use RefreshDatabase;

    public function test_registering_an_active_product_queues_a_ten_day_search(): void
    {
        Queue::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->post('/products', [
            'name' => 'Redis',
            'terms' => 'redis',
            'active' => '1',
        ])->assertRedirect(route('products.index'))
            ->assertSessionHas('status', 'Product saved. The 10-day search is queued and starts on the 10-minute cycle.');

        $product = Product::query()->where('slug', 'redis')->firstOrFail();
        $this->assertSame('pending', $product->backfill_status);

        $this->actingAs($user)->get('/products')
            ->assertOk()
            ->assertSee('Queued')
            ->assertDontSee('>Tech<', false);

        Queue::assertPushed(BackfillProductAlerts::class, function (BackfillProductAlerts $job) use ($product): bool {
            return $job->productId === $product->id;
        });
    }

    public function test_the_backfill_queue_starts_every_ten_minutes(): void
    {
        $event = collect(Schedule::events())
            ->first(fn ($event): bool => str_contains((string) $event->command, 'cve:backfill-queue'));

        $this->assertNotNull($event);
        $this->assertSame('*/10 * * * *', $event->expression);
    }

    public function test_a_searching_product_is_labelled_on_the_list(): void
    {
        $user = User::factory()->create();
        Product::factory()->create([
            'name' => 'Stirling',
            'slug' => 'stirling',
            'terms' => ['stirling'],
            'active' => true,
            'backfill_status' => 'running',
        ]);

        $this->actingAs($user)->get('/products')->assertOk()->assertSee('Searching');
    }

    public function test_a_failed_search_returns_the_product_to_the_queue(): void
    {
        $product = Product::factory()->create([
            'name' => 'Stirling',
            'slug' => 'stirling',
            'terms' => ['stirling'],
            'active' => true,
            'backfill_status' => 'running',
        ]);

        (new BackfillProductAlerts($product->id))->failed(new RuntimeException('worker stopped'));

        $this->assertSame('pending', $product->fresh()->backfill_status);
    }

    public function test_an_interrupted_search_is_released_without_dropping_its_unique_lock(): void
    {
        DB::table('jobs')->insert([
            'queue' => 'default',
            'payload' => '{}',
            'attempts' => 1,
            'reserved_at' => time(),
            'available_at' => time(),
            'created_at' => time(),
        ]);
        DB::table('cache_locks')->insert([
            [
                'key' => 'cve-monitor-cache-framework/schedule-abc',
                'owner' => 'owner',
                'expiration' => time() + 1000,
            ],
            [
                'key' => 'cve-monitor-cache-laravel_unique_job:App\\Jobs\\BackfillProductAlerts:10',
                'owner' => 'owner',
                'expiration' => time() + 1000,
            ],
        ]);

        $released = app(StaleBackfillLock::class)->release();

        $this->assertSame(1, $released);
        $this->assertNull(DB::table('jobs')->value('reserved_at'));
        $this->assertSame(0, (int) DB::table('jobs')->value('attempts'));
        $this->assertSame(0, DB::table('cache_locks')->where('key', 'like', '%schedule-%')->count());
        $this->assertSame(1, DB::table('cache_locks')->count());
    }

    public function test_release_only_leaves_the_queued_search_untouched(): void
    {
        DB::table('jobs')->insert([
            'queue' => 'default',
            'payload' => '{}',
            'attempts' => 0,
            'reserved_at' => null,
            'available_at' => time(),
            'created_at' => time(),
        ]);

        $this->assertSame(0, Artisan::call('cve:backfill-queue', ['--release-only' => true]));
        $this->assertSame(0, (int) DB::table('jobs')->value('attempts'));
        $this->assertSame(1, DB::table('jobs')->count());
    }
}
