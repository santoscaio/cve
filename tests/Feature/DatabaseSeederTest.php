<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_the_watched_products_and_the_admin_user(): void
    {
        $this->app['env'] = 'local';
        putenv('ADMIN_EMAIL=admin@cve-monitor.local');
        putenv('ADMIN_PASSWORD=secret-password');
        $_ENV['ADMIN_EMAIL'] = 'admin@cve-monitor.local';
        $_SERVER['ADMIN_EMAIL'] = 'admin@cve-monitor.local';
        $_ENV['ADMIN_PASSWORD'] = 'secret-password';
        $_SERVER['ADMIN_PASSWORD'] = 'secret-password';

        $this->seed();

        $this->assertSame(6, Product::query()->count());
        $this->assertSame(['wordpress'], Product::query()->where('slug', 'php')->firstOrFail()->excludes);
        $this->assertDatabaseHas('products', ['slug' => 'uptime-kuma']);
        $this->assertTrue(User::query()->where('email', 'admin@cve-monitor.local')->exists());
    }
}
