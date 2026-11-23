<?php

namespace Tests\Unit;

use App\Models\User;
use App\Service\Auth\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AuthServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_attempts_login_and_logs_out(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@cve-monitor.local',
        ]);
        $auth = app(AuthService::class);

        $this->assertFalse($auth->attempt($user->email, 'nope', false));
        $this->assertTrue($auth->attempt($user->email, 'password', true));
        $this->assertTrue(Auth::check());

        $auth->logout();

        $this->assertFalse(Auth::check());
    }
}
