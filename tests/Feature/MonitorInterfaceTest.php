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
            'tech' => '',
            'active' => '1',
        ])->assertRedirect(route('products.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('products', [
            'slug' => 'redis',
            'active' => true,
            'backfill_status' => 'pending',
        ]);

        $this->actingAs($user)->put('/products/redis', [
            'name' => 'Redis',
            'terms' => '   ',
            'active' => '1',
        ])->assertSessionHasErrors('terms');

        $this->actingAs($user)->put('/products/redis', [
            'name' => 'Redis',
            'terms' => 'redis',
            'tech' => 'redis',
            'active' => '0',
        ])->assertRedirect(route('products.index'));

        $this->assertDatabaseHas('products', [
            'slug' => 'redis',
            'tech' => 'redis',
            'active' => false,
        ]);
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
        $dashboard->assertSee('a hoje, 23/11')->assertSee('25/10');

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
            ->assertSee('Alto')
            ->assertSee('8.7')
            ->assertSee('4.2')
            ->assertSee('Nota')
            ->assertSee('KEV')
            ->assertSee('Não')
            ->assertSeeInOrder(['Nível', 'Data', 'CVE', 'Nota', 'KEV', 'Termo'])
            ->assertSee('id="alert-dialog"', false)
            ->assertSee('data-alert-detail', false);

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
            ->assertSee('Excluir');

        $this->actingAs($user)->delete('/products/redis')
            ->assertRedirect(route('products.index'))
            ->assertSessionHas('status', 'Produto excluído.');

        $this->assertDatabaseMissing('products', ['slug' => 'redis']);
        $this->actingAs($user)->get('/products')->assertOk()->assertDontSee('Redis');
    }

    public function test_guests_cannot_delete_a_product(): void
    {
        Product::factory()->create(['slug' => 'redis']);

        $this->delete('/products/redis')->assertRedirect(route('login'));

        $this->assertDatabaseHas('products', ['slug' => 'redis']);
    }
}
