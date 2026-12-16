<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_php_without_exclusions_and_the_admin_user(): void
    {
        $this->app['env'] = 'local';
        putenv('ADMIN_EMAIL=admin@cve-monitor.local');
        putenv('ADMIN_PASSWORD=secret-password');
        $_ENV['ADMIN_EMAIL'] = 'admin@cve-monitor.local';
        $_SERVER['ADMIN_EMAIL'] = 'admin@cve-monitor.local';
        $_ENV['ADMIN_PASSWORD'] = 'secret-password';
        $_SERVER['ADMIN_PASSWORD'] = 'secret-password';

        $this->seed();

        $this->assertSame(1, Product::query()->count());
        $php = Product::query()->where('slug', 'php')->firstOrFail();
        $this->assertSame(['php'], $php->terms);
        $this->assertSame([], $php->excludes);
        $this->assertTrue(User::query()->where('email', 'admin@cve-monitor.local')->exists());
    }

    public function test_reseeding_does_not_overwrite_an_existing_php_product(): void
    {
        $this->seed();

        $php = Product::query()->where('slug', 'php')->firstOrFail();
        $php->forceFill([
            'excludes' => ['wordpress', 'joomla'],
            'terms' => ['php', 'php-fpm'],
        ])->save();

        $this->seed();

        $php->refresh();
        $this->assertSame(['wordpress', 'joomla'], $php->excludes);
        $this->assertSame(['php', 'php-fpm'], $php->terms);
        $this->assertSame(1, Product::query()->count());
    }
}
