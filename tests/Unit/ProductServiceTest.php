<?php

namespace Tests\Unit;

use App\Jobs\BackfillProductAlerts;
use App\Models\Alert;
use App\Models\CveEntry;
use App\Models\Product;
use App\Service\Products\ProductService;
use Illuminate\Bus\UniqueLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProductServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_unique_slug_and_rejects_blank_terms(): void
    {
        Queue::fake();
        $service = app(ProductService::class);
        $first = $service->create([
            'name' => 'MySQL',
            'terms' => "mysql\nmysql",
            'tech' => 'mysql',
            'active' => true,
        ]);
        $second = $service->create([
            'name' => 'MySQL',
            'terms' => 'mysql',
            'active' => false,
        ]);

        $this->assertSame(['mysql'], $first->terms);
        $this->assertSame([], $first->excludes);

        $service->update($first, [
            'name' => 'MySQL',
            'terms' => 'mysql',
            'excludes' => "wordpress\nwordpress",
            'active' => true,
        ]);
        $this->assertSame(['wordpress'], $first->fresh()->excludes);
        $this->assertSame('mysql', $first->slug);
        $this->assertSame('pending', $first->backfill_status);
        $this->assertSame('mysql-2', $second->slug);
        $this->assertFalse($second->active);
        $this->assertNull($second->backfill_status);
        Queue::assertPushed(BackfillProductAlerts::class, fn (BackfillProductAlerts $job): bool => $job->productId === $first->id);
        Queue::assertPushed(BackfillProductAlerts::class, 1);

        $this->expectException(ValidationException::class);
        $service->update($first, [
            'name' => 'MySQL',
            'terms' => " \n ",
            'active' => true,
        ]);

        $this->assertInstanceOf(Product::class, $first->fresh());
    }

    public function test_delete_removes_the_product_its_alerts_and_the_queued_search(): void
    {
        $product = Product::factory()->create(['name' => 'Redis', 'slug' => 'redis']);
        $other = Product::factory()->create(['name' => 'Plex', 'slug' => 'plex']);
        $entry = CveEntry::factory()->create();
        Alert::factory()->create([
            'product_id' => $product->id,
            'cve_entry_id' => $entry->id,
        ]);
        Alert::factory()->create([
            'product_id' => $other->id,
            'cve_entry_id' => $entry->id,
        ]);
        $this->queueSearch($product);
        $this->queueSearch($other);
        $lock = Cache::lock(UniqueLock::getKey(new BackfillProductAlerts($product->id)), 60);
        $this->assertTrue($lock->get());

        try {
            app(ProductService::class)->delete($product, 'Other');
            $this->fail('A removal without the product name was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('name', $exception->errors());
        }

        $this->assertDatabaseHas('products', ['id' => $product->id]);
        app(ProductService::class)->delete($product, 'redis');

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertDatabaseMissing('alerts', ['product_id' => $product->id]);
        $this->assertDatabaseHas('cve_entries', ['id' => $entry->id]);
        $this->assertDatabaseHas('alerts', ['product_id' => $other->id]);
        $this->assertSame(1, DB::table('jobs')->count());
        $this->assertTrue(Cache::lock(UniqueLock::getKey(new BackfillProductAlerts($product->id)), 60)->get());
    }

    private function queueSearch(Product $product): void
    {
        DB::table('jobs')->insert([
            'queue' => 'default',
            'payload' => json_encode([
                'data' => [
                    'commandName' => BackfillProductAlerts::class,
                    'command' => 'O:30:"App\\Jobs\\BackfillProductAlerts":1:{s:9:"productId";i:'.$product->id.';}',
                ],
            ]),
            'attempts' => 0,
            'reserved_at' => null,
            'available_at' => time(),
            'created_at' => time(),
        ]);
    }
}
