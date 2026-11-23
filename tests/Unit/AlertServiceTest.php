<?php

namespace Tests\Unit;

use App\Models\Alert;
use App\Models\Product;
use App\Service\Alerts\AlertService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlertServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_every_alert_for_a_product_newest_first(): void
    {
        $product = Product::factory()->create();
        $older = Alert::factory()->create([
            'product_id' => $product->id,
            'alert_on' => '2026-11-01',
        ]);
        $newer = Alert::factory()->create([
            'product_id' => $product->id,
            'alert_on' => '2026-11-20',
        ]);
        Alert::factory()->create();

        $alerts = app(AlertService::class)->forProduct($product);

        $this->assertCount(2, $alerts);
        $this->assertTrue($alerts[0]->is($newer));
        $this->assertTrue($alerts[1]->is($older));
        $this->assertTrue($alerts[0]->relationLoaded('cveEntry'));
    }
}
