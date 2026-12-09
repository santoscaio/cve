<?php

namespace Tests\Unit;

use App\Models\Alert;
use App\Models\CveEntry;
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

        $service = app(AlertService::class);
        $alerts = $service->forProduct($product);

        $this->assertSame(25, $service->perPage());
        $this->assertSame(2, $alerts->total());
        $this->assertTrue($alerts[0]->is($newer));
        $this->assertTrue($alerts[1]->is($older));
        $this->assertTrue($alerts[0]->relationLoaded('cveEntry'));
        $this->assertCount(2, $service->scores($product));
    }

    public function test_the_page_size_comes_from_configuration_and_invalid_values_use_25(): void
    {
        $product = Product::factory()->create();
        Alert::factory()->count(3)->create([
            'product_id' => $product->id,
        ]);
        $service = app(AlertService::class);

        config(['cve.alerts_per_page' => 2]);
        $first = $service->forProduct($product);
        $this->assertSame(2, $service->perPage());
        $this->assertCount(2, $first);
        $this->assertSame(3, $first->total());

        config(['cve.alerts_per_page' => 'nope']);
        $this->assertSame(25, $service->perPage());
    }

    public function test_level_and_kev_narrow_every_page_without_changing_the_score_totals(): void
    {
        config(['cve.alerts_per_page' => 1]);
        $product = Product::factory()->create();
        $highKev = CveEntry::factory()->create(['cvss' => 8.1, 'kev' => true]);
        $high = CveEntry::factory()->create(['cvss' => 7.2, 'kev' => false]);
        $medium = CveEntry::factory()->create(['cvss' => 5.0, 'kev' => false]);
        Alert::factory()->create(['product_id' => $product->id, 'cve_entry_id' => $highKev->id, 'alert_on' => '2026-11-20']);
        Alert::factory()->create(['product_id' => $product->id, 'cve_entry_id' => $high->id, 'alert_on' => '2026-11-01']);
        Alert::factory()->create(['product_id' => $product->id, 'cve_entry_id' => $medium->id, 'alert_on' => '2026-11-19']);

        $service = app(AlertService::class);
        $highPage = $service->forProduct($product, 'high');
        $this->assertSame(2, $highPage->total());
        $this->assertCount(1, $highPage);
        $this->assertTrue($highPage[0]->cveEntry->is($highKev));

        request()->merge(['page' => 2]);
        $olderPage = $service->forProduct($product, 'high');
        $this->assertTrue($olderPage[0]->cveEntry->is($high));

        request()->merge(['page' => 1]);
        $kev = $service->forProduct($product, 'high', true);
        $this->assertSame(1, $kev->total());
        $this->assertTrue($kev[0]->cveEntry->is($highKev));
        $this->assertSame(3, $service->scores($product)->count());
        $this->assertSame(3, $service->forProduct($product, 'nope')->total());
    }
}
