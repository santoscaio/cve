<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\CveEntry;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class MonitorInterfaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_rejects_unknown_credentials_and_accepts_a_user(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@cve-monitor.local',
        ]);

        $this->post('/login', [
            'email' => 'admin@cve-monitor.local',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_authenticated_user_can_register_and_edit_a_product(): void
    {
        Queue::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->post('/products', [
            'name' => 'Redis',
            'terms' => "redis\nvalkey",
            'excludes' => "valkey cluster\nvalkey cluster",
            'tech' => '',
            'active' => '1',
        ])->assertRedirect(route('products.index'))
            ->assertSessionHas('status');

        $created = Product::query()->where('slug', 'redis')->firstOrFail();
        $this->assertSame(['valkey cluster'], $created->excludes);
        $this->assertDatabaseHas('products', [
            'slug' => 'redis',
            'active' => true,
            'backfill_status' => 'pending',
        ]);

        $this->actingAs($user)->get('/products/redis/edit')
            ->assertOk()
            ->assertSee('name="excludes"', false)
            ->assertSee('product-form', false)
            ->assertSee('product-pair', false)
            ->assertSee('product-status', false)
            ->assertSee('>State</p>', false)
            ->assertSee('valkey cluster');

        $this->actingAs($user)->put('/products/redis', [
            'name' => 'Redis',
            'terms' => '   ',
            'active' => '1',
        ])->assertSessionHasErrors('terms');

        $this->actingAs($user)->put('/products/redis', [
            'name' => 'Redis',
            'terms' => 'redis',
            'excludes' => '',
            'tech' => 'redis',
            'active' => '0',
        ])->assertRedirect(route('products.index'));

        $updated = Product::query()->where('slug', 'redis')->firstOrFail();
        $this->assertSame([], $updated->excludes);
        $this->assertDatabaseHas('products', [
            'slug' => 'redis',
            'tech' => 'redis',
            'active' => false,
        ]);
    }

    public function test_saving_an_exclusion_drops_matching_alerts(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create([
            'name' => 'PHP',
            'slug' => 'php',
            'tech' => 'php',
            'terms' => ['php'],
            'excludes' => [],
        ]);
        $plugin = CveEntry::factory()->create([
            'title' => 'WordPress plugin PHP object injection',
            'product_label' => 'Some Plugin',
        ]);
        $core = CveEntry::factory()->create([
            'title' => 'Use after free in PHP 8.3',
            'product_label' => 'PHP',
        ]);
        Alert::factory()->create([
            'product_id' => $product->id,
            'cve_entry_id' => $plugin->id,
            'matched_term' => 'php',
        ]);
        Alert::factory()->create([
            'product_id' => $product->id,
            'cve_entry_id' => $core->id,
            'matched_term' => 'php',
        ]);

        $this->actingAs($user)->put('/products/php', [
            'name' => 'PHP',
            'terms' => 'php',
            'excludes' => 'wordpress',
            'tech' => 'php',
            'active' => '1',
        ])->assertRedirect(route('products.index'));

        $this->assertSame(['wordpress'], $product->fresh()->excludes);
        $this->assertDatabaseMissing('alerts', ['cve_entry_id' => $plugin->id]);
        $this->assertDatabaseHas('alerts', ['cve_entry_id' => $core->id]);
    }

    public function test_dashboard_counts_alerts_per_day_and_the_product_lists_them(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-23 12:00:00', 'Europe/Lisbon'));
        $user = User::factory()->create();
        $product = Product::factory()->create([
            'name' => 'Portainer',
            'slug' => 'portainer',
        ]);
        $entry = CveEntry::factory()->create([
            'cve_id' => 'CVE-2026-134804',
            'title' => 'Portainer authorization bypass',
            'cvss' => 8.7,
            'kev' => true,
            'url' => 'https://cve.now/CVE-2026-134804',
        ]);
        Alert::factory()->create([
            'product_id' => $product->id,
            'cve_entry_id' => $entry->id,
            'matched_term' => 'portainer',
            'alert_on' => '2026-11-23',
        ]);

        $dashboard = $this->actingAs($user)->get('/');
        $dashboard->assertOk();
        $row = collect($dashboard->viewData('rows'))->first(fn (array $row): bool => $row['product']->is($product));
        $this->assertSame(1, $row['total']);
        $this->assertSame(1, $row['counts']['2026-11-23']);
        $dashboard->assertSee('to today, 23/11')->assertSee('25/10');
        $dashboard->assertDontSee('One chart per product');
        $dashboard->assertSee('Vulnerabilities per day');

        $plain = CveEntry::factory()->create([
            'cve_id' => 'CVE-2026-100002',
            'title' => 'Plain issue',
            'cvss' => 4.2,
            'kev' => false,
        ]);
        Alert::factory()->create([
            'product_id' => $product->id,
            'cve_entry_id' => $plain->id,
            'matched_term' => 'portainer',
            'alert_on' => '2026-11-22',
        ]);

        $this->actingAs($user)
            ->get('/products/portainer/alerts')
            ->assertOk()
            ->assertSee('CVE-2026-134804')
            ->assertSee('Portainer authorization bypass')
            ->assertSee('High')
            ->assertSee('8.7')
            ->assertSee('4.2')
            ->assertSee('Score')
            ->assertSee('KEV')
            ->assertSee('No')
            ->assertSeeInOrder(['Level', 'Date', 'CVE', 'Score', 'KEV', 'Term'])
            ->assertSee('id="alert-dialog"', false)
            ->assertSee('aria-label="Close"', false)
            ->assertSee('English · Title', false)
            ->assertDontSee('Portuguese · Title', false)
            ->assertSee('data-alert-close', false)
            ->assertSee('data-alert-detail', false)
            ->assertSee('cursor-pointer', false)
            ->assertDontSee('Voltar ao dashboard')
            ->assertSee('data-alert-filter="high"', false)
            ->assertSee('data-alert-filter="medium"', false)
            ->assertSee('data-alert-filter="kev"', false)
            ->assertDontSee('data-alert-filter="none"', false)
            ->assertDontSee('data-alert-filter="unknown"', false)
            ->assertDontSee('None 0')
            ->assertDontSee('No CVSS')
            ->assertSee('data-level="high"', false)
            ->assertSee('data-level="medium"', false)
            ->assertSee('data-kev="1"', false);

        Carbon::setTestNow();
    }

    public function test_guests_cannot_open_products(): void
    {
        $this->get('/products')->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_delete_a_watched_product(): void
    {
        $user = User::factory()->create();
        Product::factory()->create([
            'name' => 'Redis',
            'slug' => 'redis',
        ]);

        $this->actingAs($user)->get('/products')
            ->assertOk()
            ->assertSee('id="remove-product-dialog"', false)
            ->assertSee('Are you sure? Type the name to confirm.', false)
            ->assertSee('data-remove-name="Redis"', false)
            ->assertDontSee('Delete this product and its alerts?', false);

        $this->actingAs($user)->delete('/products/redis', [
            'name' => 'Other',
        ])->assertSessionHasErrors('name');
        $this->assertDatabaseHas('products', ['slug' => 'redis']);

        $this->actingAs($user)->delete('/products/redis', [
            'name' => 'Redis',
        ])->assertRedirect(route('products.index'))
            ->assertSessionHas('status', 'Product deleted.');

        $this->assertDatabaseMissing('products', ['slug' => 'redis']);
        $this->actingAs($user)->get('/products')->assertOk()->assertDontSee('Redis');
    }

    public function test_the_alert_list_pages_using_the_configured_size(): void
    {
        config(['cve.alerts_per_page' => 1]);
        $user = User::factory()->create();
        $product = Product::factory()->create(['name' => 'PHP', 'slug' => 'php']);
        $older = CveEntry::factory()->create(['cve_id' => 'CVE-2026-100001', 'cvss' => 9.1]);
        $newer = CveEntry::factory()->create(['cve_id' => 'CVE-2026-100002', 'cvss' => 5.0]);
        Alert::factory()->create([
            'product_id' => $product->id,
            'cve_entry_id' => $older->id,
            'alert_on' => '2026-11-01',
        ]);
        Alert::factory()->create([
            'product_id' => $product->id,
            'cve_entry_id' => $newer->id,
            'alert_on' => '2026-11-20',
        ]);

        $this->actingAs($user)->get('/products/php/alerts')
            ->assertOk()
            ->assertSee('2 alert(s), newest first.', false)
            ->assertSee('CVE-2026-100002')
            ->assertDontSee('CVE-2026-100001')
            ->assertSee('Critical 9.0–10: 1', false)
            ->assertSee('1–1 of 2', false)
            ->assertSee('aria-label="Pagination"', false)
            ->assertSee('« Previous', false)
            ->assertSee('Next »', false)
            ->assertDontSee('&laquo;', false)
            ->assertDontSee('&raquo;', false);

        $this->actingAs($user)->get('/products/php/alerts?page=2')
            ->assertOk()
            ->assertSee('CVE-2026-100001')
            ->assertDontSee('CVE-2026-100002');
    }

    public function test_alert_pages_follow_the_severity_and_kev_filters(): void
    {
        config(['cve.alerts_per_page' => 1]);
        $user = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Node', 'slug' => 'node']);
        $highKev = CveEntry::factory()->create(['cve_id' => 'CVE-2026-200001', 'cvss' => 8.1, 'kev' => true]);
        $high = CveEntry::factory()->create(['cve_id' => 'CVE-2026-200002', 'cvss' => 7.2, 'kev' => false]);
        $medium = CveEntry::factory()->create(['cve_id' => 'CVE-2026-200003', 'cvss' => 5.0, 'kev' => false]);
        Alert::factory()->create(['product_id' => $product->id, 'cve_entry_id' => $highKev->id, 'alert_on' => '2026-12-04']);
        Alert::factory()->create(['product_id' => $product->id, 'cve_entry_id' => $high->id, 'alert_on' => '2026-12-01']);
        Alert::factory()->create(['product_id' => $product->id, 'cve_entry_id' => $medium->id, 'alert_on' => '2026-12-03']);

        $this->actingAs($user)->get('/products/node/alerts?level=high')
            ->assertOk()
            ->assertSee('CVE-2026-200001')
            ->assertDontSee('CVE-2026-200002')
            ->assertDontSee('CVE-2026-200003')
            ->assertSee('1–1 of 2', false)
            ->assertSee('level=high', false)
            ->assertSee('page=2', false)
            ->assertSee('High 7.0–8.9: 2', false)
            ->assertSee('Medium 4.0–6.9: 1', false)
            ->assertSee('aria-pressed="true"', false);

        $this->actingAs($user)->get('/products/node/alerts?level=high&page=2')
            ->assertOk()
            ->assertSee('CVE-2026-200002')
            ->assertDontSee('CVE-2026-200001')
            ->assertDontSee('CVE-2026-200003');

        $this->actingAs($user)->get('/products/node/alerts?level=high&kev=1')
            ->assertOk()
            ->assertSee('CVE-2026-200001')
            ->assertDontSee('CVE-2026-200002')
            ->assertDontSee('CVE-2026-200003')
            ->assertSee('High 7.0–8.9: 2', false);

        $this->actingAs($user)->get('/products/node/alerts?level=low')
            ->assertOk()
            ->assertSee('No alerts match this filter.')
            ->assertDontSee('CVE-2026-200001')
            ->assertSee('High 7.0–8.9: 2', false);
    }

    public function test_pages_show_the_release_and_the_author(): void
    {
        putenv('APP_VERSION=9.9.9');
        $_ENV['APP_VERSION'] = '9.9.9';
        $_SERVER['APP_VERSION'] = '9.9.9';

        $version = config('app.version');

        $this->assertSame('1.0.3', $version);

        $this->get('/login')
            ->assertOk()
            ->assertSee('>'.$version.'<', false)
            ->assertSee('Developed by', false)
            ->assertSee('href="https://santoscaio.com"', false)
            ->assertSee('CaioSantos (santoscaio.com)', false);

        $this->actingAs(User::factory()->create())->get('/')
            ->assertOk()
            ->assertSee('>'.$version.'<', false)
            ->assertSee('CaioSantos (santoscaio.com)', false);
    }

    public function test_guests_cannot_delete_a_product(): void
    {
        Product::factory()->create(['slug' => 'redis']);

        $this->delete('/products/redis')->assertRedirect(route('login'));

        $this->assertDatabaseHas('products', ['slug' => 'redis']);
    }
}
