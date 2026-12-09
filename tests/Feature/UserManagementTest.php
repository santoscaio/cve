<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_authenticated_user_can_manage_accounts_and_change_their_password(): void
    {
        $actor = User::factory()->create([
            'email' => 'admin@cve-monitor.local',
        ]);

        $this->actingAs($actor)->post('/users', [
            'name' => 'Bruno',
            'email' => 'bruno@example.com',
            'password' => 'password-1',
            'password_confirmation' => 'password-1',
            'portuguese' => '1',
        ])->assertRedirect(route('users.index'));

        $this->actingAs($actor)->get('/users')
            ->assertOk()
            ->assertSee('Bruno')
            ->assertSee('aria-label="Edit"', false)
            ->assertSee('aria-label="Telegram"', false)
            ->assertSee('aria-label="Locked"', false)
            ->assertSee('aria-label="Remove"', false)
            ->assertSee('id="remove-user-dialog"', false)
            ->assertSee('Are you sure? Type the email to confirm.', false)
            ->assertSee('data-remove-email="bruno@example.com"', false)
            ->assertSee('>Users</a>', false)
            ->assertDontSee('>Utilizadores</a>', false)
            ->assertDontSee('>Telegram</a>', false)
            ->assertDontSee('aria-label="Change password"', false);
        $this->actingAs($actor)->get('/')->assertOk()->assertDontSee('name="portuguese"', false);
        $this->actingAs($actor)->get('/users/create')->assertOk()
            ->assertSee('New user')
            ->assertSee('user-pair', false)
            ->assertSee('id="portuguese"', false);
        $this->actingAs($actor)->get('/users/'.$actor->id.'/edit')->assertOk()
            ->assertSee('id="portuguese"', false)
            ->assertSee('name="current_password"', false)
            ->assertSee('>Users</a>', false);

        $created = User::query()->where('email', 'bruno@example.com')->first();
        $this->assertNotNull($created);
        $this->assertTrue($created->portuguese);

        $this->actingAs($actor)->put('/users/'.$created->id, [
            'name' => 'Bruno Lima',
            'email' => 'bruno@example.com',
            'password' => 'password-2',
            'password_confirmation' => 'password-2',
        ])->assertRedirect(route('users.index'));

        $this->assertTrue(Hash::check('password-2', (string) $created->fresh()->password));

        $this->actingAs($actor)->put('/users/'.$actor->id, [
            'name' => $actor->name,
            'email' => $actor->email,
            'current_password' => 'password',
            'password' => 'password-3',
            'password_confirmation' => 'password-3',
        ])->assertRedirect(route('users.index'));

        $this->assertTrue(Hash::check('password-3', (string) $actor->fresh()->password));

        $this->actingAs($actor)->put('/users/'.$created->id, [
            'name' => 'Bruno Lima',
            'email' => 'bruno@example.com',
            'password' => 'password-4',
            'password_confirmation' => 'password-4',
        ])->assertRedirect(route('users.index'));

        $this->assertTrue(Hash::check('password-4', (string) $created->fresh()->password));
        $this->actingAs($actor)->get('/users/'.$created->id.'/edit')
            ->assertOk()
            ->assertDontSee('name="current_password"', false);

        $this->actingAs($actor)->delete('/users/'.$actor->id)->assertSessionHasErrors('user');
        $this->actingAs($actor)->delete('/users/'.$created->id, [
            'email' => 'other@example.com',
        ])->assertSessionHasErrors('email');
        $this->assertModelExists($created);
        $this->actingAs($actor)->delete('/users/'.$created->id, [
            'email' => 'bruno@example.com',
        ])->assertRedirect(route('users.index'));
        $this->assertModelMissing($created);
    }

    public function test_guests_cannot_open_user_management(): void
    {
        $this->get('/users')->assertRedirect(route('login'));
    }

    public function test_the_dashboard_renders_a_chart_for_each_product(): void
    {
        $user = User::factory()->create();
        \App\Models\Product::factory()->create(['name' => 'Plex', 'slug' => 'plex']);

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('Alerts for Plex over the last 30 days')
            ->assertSee('dashboard-charts', false)
            ->assertSee('dashboard-chart', false)
            ->assertSee('preserveAspectRatio="none"', false)
            ->assertDontSee('h-28', false)
            ->assertDontSee('max-w-7xl', false)
            ->assertDontSee('md:grid-cols-3', false)
            ->assertSee('<svg', false);
    }
}
