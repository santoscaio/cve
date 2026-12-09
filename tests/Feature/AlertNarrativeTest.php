<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\CveEntry;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AlertNarrativeTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_alert_opens_as_portuguese_and_english_json_and_caches_the_translation(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://api.mymemory.translated.net/*' => Http::response([
                'responseStatus' => 200,
                'responseData' => ['translatedText' => 'Texto em português'],
            ]),
        ]);

        [$user, $product, $alert] = $this->alert(portuguese: true);

        $first = $this->actingAs($user)->getJson("/products/{$product->slug}/alerts/{$alert->id}");
        $first->assertOk();
        $first->assertJsonPath('en.summary', 'A path is exposed.');
        $first->assertJsonPath('pt.summary', 'Texto em português');
        $first->assertJsonPath('en.title', 'Plex path leak');
        $first->assertJsonPath('pt.conditions', 'Texto em português');
        $first->assertJsonPath('pending', false);
        $first->assertJsonPath('level.label', 'High');

        $sent = Http::recorded()->count();
        $this->assertGreaterThan(0, $sent);

        $this->actingAs($user)->getJson("/products/{$product->slug}/alerts/{$alert->id}")->assertOk();
        $this->assertSame($sent, Http::recorded()->count());
    }

    public function test_a_missing_translation_keeps_the_english_text(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://api.mymemory.translated.net/*' => Http::response([], 503),
        ]);

        [$user, $product, $alert] = $this->alert(portuguese: true);

        $this->actingAs($user)
            ->getJson("/products/{$product->slug}/alerts/{$alert->id}")
            ->assertOk()
            ->assertJsonPath('en.summary', 'A path is exposed.')
            ->assertJsonPath('pt.summary', null);
    }

    public function test_an_alert_from_another_product_is_not_found_and_guests_are_redirected(): void
    {
        [$user, $product, $alert] = $this->alert();
        $other = Product::factory()->create(['slug' => 'php']);

        $this->actingAs($user)
            ->getJson("/products/{$other->slug}/alerts/{$alert->id}")
            ->assertNotFound();

        auth()->logout();

        $this->get("/products/{$product->slug}/alerts/{$alert->id}")
            ->assertRedirect(route('login'));
    }

    public function test_the_alert_list_offers_the_detail_dialog(): void
    {
        [$user, $product] = $this->alert();

        $this->actingAs($user)
            ->get("/products/{$product->slug}/alerts")
            ->assertOk()
            ->assertSee('id="alert-dialog"', false)
            ->assertSee('m-auto h-fit', false)
            ->assertSeeInOrder(['id="alert-dialog-title"', 'id="alert-dialog-link"', 'Open on cve.now', 'id="alert-dialog-meta"'], false)
            ->assertSee('first:border-t-0', false)
            ->assertDontSee('Portuguese · Summary', false)
            ->assertSee('English · Summary', false)
            ->assertSee('data-alert-detail', false);
    }

    public function test_portuguese_appears_on_the_right_only_after_the_user_enables_it(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://api.mymemory.translated.net/*' => Http::response([
                'responseStatus' => 200,
                'responseData' => ['translatedText' => 'Texto em português'],
            ]),
        ]);

        [$user, $product, $alert] = $this->alert();

        $this->actingAs($user)
            ->getJson("/products/{$product->slug}/alerts/{$alert->id}")
            ->assertOk()
            ->assertJsonPath('en.summary', 'A path is exposed.')
            ->assertJsonPath('pt.summary', null);

        Http::assertNothingSent();

        $this->actingAs($user)
            ->put('/users/'.$user->id, [
                'name' => $user->name,
                'email' => $user->email,
                'portuguese' => '1',
            ])
            ->assertRedirect();

        $this->assertTrue($user->fresh()->portuguese);

        $this->actingAs($user->fresh())
            ->get("/products/{$product->slug}/alerts")
            ->assertOk()
            ->assertSeeInOrder(['English · Summary', 'Portuguese · Summary'])
            ->assertDontSee('The Portuguese text is a translation of the English content published on cve.now.');

        $this->actingAs($user->fresh())
            ->getJson("/products/{$product->slug}/alerts/{$alert->id}")
            ->assertOk()
            ->assertJsonPath('pt.summary', 'Texto em português');

        $this->actingAs($user)
            ->put('/users/'.$user->id, [
                'name' => $user->name,
                'email' => $user->email,
                'portuguese' => '0',
            ])
            ->assertRedirect();

        $this->actingAs($user->fresh())
            ->get("/products/{$product->slug}/alerts")
            ->assertOk()
            ->assertDontSee('Portuguese · Summary');
    }

    /**
     * @return array{0: User, 1: Product, 2: Alert}
     */
    private function alert(bool $portuguese = false): array
    {
        $user = User::factory()->create([
            'portuguese' => $portuguese,
        ]);
        $product = Product::factory()->create([
            'name' => 'Plex',
            'slug' => 'plex',
        ]);
        $entry = CveEntry::factory()->create([
            'cve_id' => 'CVE-2026-300001',
            'title' => 'Plex path leak',
            'cvss' => 8.7,
            'url' => 'https://cve.now/CVE-2026-300001',
            'narrative' => [
                'fetched' => true,
                'en' => [
                    'title' => 'Plex path leak',
                    'summary' => 'A path is exposed.',
                    'description' => '',
                    'impact' => '',
                    'fix' => '',
                    'conditions' => ['Plex 1.0 is affected.'],
                ],
            ],
        ]);
        $alert = Alert::factory()->create([
            'product_id' => $product->id,
            'cve_entry_id' => $entry->id,
            'matched_term' => 'plex',
            'alert_on' => '2026-11-22',
        ]);

        return [$user, $product, $alert];
    }
}
