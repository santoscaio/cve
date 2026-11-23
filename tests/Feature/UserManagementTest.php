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
        ])->assertRedirect(route('users.index'));

        $this->actingAs($actor)->get('/users')->assertOk()->assertSee('Bruno');
        $this->actingAs($actor)->get('/users/create')->assertOk()->assertSee('Novo utilizador');
        $this->actingAs($actor)->get('/password')
            ->assertOk()
            ->assertSee('Trocar senha')
            ->assertSee('data-password-toggle="current_password"', false)
            ->assertSee('data-password-toggle="password"', false)
            ->assertSee('data-password-toggle="password_confirmation"', false)
            ->assertSee('Mostrar senha')
            ->assertSee('data-password-clear', false)
            ->assertSee('Limpar');

        $created = User::query()->where('email', 'bruno@example.com')->first();
        $this->assertNotNull($created);

        $this->actingAs($actor)->put('/users/'.$created->id, [
            'name' => 'Bruno Lima',
            'email' => 'bruno@example.com',
            'password' => 'password-2',
            'password_confirmation' => 'password-2',
        ])->assertRedirect(route('users.index'));

        $this->assertTrue(Hash::check('password-2', (string) $created->fresh()->password));

        $this->actingAs($actor)->put('/password', [
            'current_password' => 'password',
            'password' => 'password-3',
            'password_confirmation' => 'password-3',
        ])->assertRedirect(route('password.edit'));

        $this->assertTrue(Hash::check('password-3', (string) $actor->fresh()->password));

        $this->actingAs($actor)->delete('/users/'.$actor->id)->assertSessionHasErrors('user');
        $this->actingAs($actor)->delete('/users/'.$created->id)->assertRedirect(route('users.index'));
        $this->assertModelMissing($created);
    }

    public function test_guests_cannot_open_user_management(): void
    {
        $this->get('/users')->assertRedirect(route('login'));
        $this->get('/password')->assertRedirect(route('login'));
    }

    public function test_the_dashboard_renders_a_chart_for_each_product(): void
    {
        $user = User::factory()->create();
        \App\Models\Product::factory()->create(['name' => 'Plex', 'slug' => 'plex']);

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('Alertas de Plex nos últimos 30 dias')
            ->assertSee('md:grid-cols-3', false)
            ->assertSee('<svg', false);
    }
}
