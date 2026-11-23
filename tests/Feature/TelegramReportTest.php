<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\CveEntry;
use App\Models\Product;
use App\Models\TelegramSubscription;
use App\Models\User;
use App\Service\Telegram\TelegramReportService;
use App\Service\Telegram\TelegramSubscriptionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schedule;
use Tests\TestCase;

class TelegramReportTest extends TestCase
{
    use RefreshDatabase;

    private string $token = '123456:AAHexampleTokenValue1234567890';

    public function test_the_daily_report_is_scheduled_for_21_in_lisbon(): void
    {
        $event = collect(Schedule::events())
            ->first(fn ($event): bool => str_contains((string) $event->command, 'cve:telegram-report'));

        $this->assertNotNull($event);
        $this->assertSame('0 21 * * *', $event->expression);
        $this->assertSame('Europe/Lisbon', $event->timezone);
    }

    public function test_a_user_can_store_a_chat_and_the_chosen_products_without_showing_the_token(): void
    {
        $actor = User::factory()->create(['email' => 'admin@cve-monitor.local']);
        $php = Product::factory()->create(['name' => 'PHP', 'slug' => 'php']);
        Product::factory()->create(['name' => 'Plex', 'slug' => 'plex']);

        $this->get('/telegram')->assertRedirect(route('login'));

        $this->actingAs($actor)->get('/telegram')
            ->assertOk()
            ->assertSee('admin@cve-monitor.local')
            ->assertSee('Por configurar');

        $this->actingAs($actor)->put('/telegram/'.$actor->id, [
            'chat_id' => '5167363673',
            'products' => [$php->id],
        ])->assertSessionHasErrors('token');

        $this->actingAs($actor)->put('/telegram/'.$actor->id, [
            'token' => $this->token,
            'chat_id' => '5167363673',
            'products' => [$php->id],
        ])->assertRedirect(route('telegram.index'));

        $stored = TelegramSubscription::query()->where('user_id', $actor->id)->firstOrFail();
        $this->assertSame($this->token, $stored->bot_token);
        $this->assertNotSame($this->token, DB::table('telegram_subscriptions')->value('bot_token'));
        $this->assertEqualsCanonicalizing([$php->id], $stored->products->pluck('id')->all());

        $this->actingAs($actor)->get('/telegram')
            ->assertOk()
            ->assertSee('5167363673')
            ->assertSee('PHP')
            ->assertDontSee($this->token);

        $this->actingAs($actor)->get('/telegram/'.$actor->id)
            ->assertOk()
            ->assertDontSee($this->token);

        $this->actingAs($actor)->put('/telegram/'.$actor->id, [
            'chat_id' => '5167363673',
            'products' => [$php->id],
        ])->assertRedirect(route('telegram.index'));

        $this->assertSame($this->token, $stored->fresh()->bot_token);

        $this->actingAs($actor)->put('/telegram/'.$actor->id, [
            'chat_id' => '',
            'products' => [],
        ])->assertRedirect(route('telegram.index'));

        $this->assertDatabaseMissing('telegram_subscriptions', ['user_id' => $actor->id]);
    }

    public function test_the_evening_report_includes_yesterday_and_today_for_the_chosen_products(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-23 21:00:00', 'Europe/Lisbon'));
        Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true])]);

        $user = User::factory()->create();
        $php = Product::factory()->create(['name' => 'PHP', 'slug' => 'php']);
        $plex = Product::factory()->create(['name' => 'Plex', 'slug' => 'plex']);
        app(TelegramSubscriptionService::class)->save($user, [
            'token' => $this->token,
            'chat_id' => '5167363673',
            'products' => [$php->id],
        ]);

        $this->alert($php, 'CVE-2026-200001', '9.8', true, '2026-11-22', 'PHP input bug');
        $this->alert($php, 'CVE-2026-200004', '6.5', false, '2026-11-23', 'PHP bug from today');
        $this->alert($php, 'CVE-2026-200002', '3.1', false, '2026-11-21', 'Old PHP bug');
        $this->alert($plex, 'CVE-2026-200003', '8.0', true, '2026-11-22', 'Plex bug');

        $result = app(TelegramReportService::class)->sendDaily();

        $this->assertSame(['sent' => 1, 'failed' => 0], $result);
        Http::assertSent(function ($request): bool {
            $text = (string) ($request->data()['text'] ?? '');

            return $request->data()['chat_id'] === '5167363673'
                && str_contains($text, 'Alertas de 2026-11-22 a 2026-11-23')
                && str_contains($text, 'CVE-2026-200001')
                && str_contains($text, 'CVE-2026-200004')
                && str_contains($text, 'Crítico')
                && str_contains($text, 'KEV')
                && str_contains($text, 'nota 9.8')
                && ! str_contains($text, 'CVE-2026-200002')
                && ! str_contains($text, 'CVE-2026-200003')
                && ! str_contains($text, 'Plex')
                && ! str_contains($text, $this->token);
        });

        Carbon::setTestNow();
    }

    public function test_a_refused_message_does_not_expose_the_token(): void
    {
        Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => false, 'description' => 'chat not found'], 400)]);
        $user = User::factory()->create();
        $product = Product::factory()->create();
        app(TelegramSubscriptionService::class)->save($user, [
            'token' => $this->token,
            'chat_id' => '42',
            'products' => [$product->id],
        ]);

        $this->artisan('cve:telegram-report')
            ->expectsOutputToContain('Falhas: 1')
            ->doesntExpectOutputToContain($this->token)
            ->assertExitCode(1);
    }

    public function test_the_buttons_send_a_test_message_or_yesterdays_summary(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-23 16:00:00', 'Europe/Lisbon'));
        Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true])]);
        $actor = User::factory()->create();
        $product = Product::factory()->create(['name' => 'PHP', 'slug' => 'php']);
        app(TelegramSubscriptionService::class)->save($actor, [
            'token' => $this->token,
            'chat_id' => '5167363673',
            'products' => [$product->id],
        ]);
        $this->alert($product, 'CVE-2026-300001', '7.5', false, '2026-11-22', 'PHP summary bug');

        $this->actingAs($actor)->get('/telegram')
            ->assertOk()
            ->assertSee('aria-label="Enviar teste"', false)
            ->assertSee('aria-label="Enviar resumo"', false)
            ->assertSee('aria-label="Configurar"', false);

        $this->actingAs($actor)->post('/telegram/'.$actor->id.'/test')
            ->assertRedirect()
            ->assertSessionHas('status', 'Mensagem de teste enviada.');

        $this->actingAs($actor)->post('/telegram/'.$actor->id.'/report')
            ->assertRedirect()
            ->assertSessionHas('status', 'Resumo enviado.');

        $texts = [];
        Http::assertSent(function ($request) use (&$texts): bool {
            $texts[] = (string) ($request->data()['text'] ?? '');

            return ! str_contains((string) ($request->data()['text'] ?? ''), $this->token);
        });
        $joined = implode("\n", $texts);
        $this->assertStringContainsString('Mensagem de teste', $joined);
        $this->assertStringContainsString('CVE-2026-300001', $joined);
        $this->assertStringContainsString('Alertas de 2026-11-22 a 2026-11-23', $joined);

        Carbon::setTestNow();
    }

    public function test_a_missing_channel_cannot_send(): void
    {
        Http::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->post('/telegram/'.$user->id.'/test')->assertSessionHasErrors('telegram');
        $this->actingAs($user)->post('/telegram/'.$user->id.'/report')->assertSessionHasErrors('telegram');
        Http::assertNothingSent();
    }

    private function alert(Product $product, string $cve, string $score, bool $kev, string $day, string $title): void
    {
        $entry = CveEntry::factory()->create([
            'cve_id' => $cve,
            'title' => $title,
            'url' => 'https://cve.now/'.$cve,
            'cvss' => $score,
            'kev' => $kev,
        ]);
        Alert::factory()->create([
            'product_id' => $product->id,
            'cve_entry_id' => $entry->id,
            'matched_term' => 'php',
            'alert_on' => $day,
        ]);
    }
}
