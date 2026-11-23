<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            ['name' => 'PHP', 'slug' => 'php', 'tech' => 'php', 'terms' => ['php'], 'excludes' => ['wordpress']],
            ['name' => 'Laravel', 'slug' => 'laravel', 'tech' => 'laravel', 'terms' => ['laravel']],
            ['name' => 'MySQL', 'slug' => 'mysql', 'tech' => null, 'terms' => ['mysql']],
            ['name' => 'Uptime Kuma', 'slug' => 'uptime-kuma', 'tech' => null, 'terms' => ['uptime kuma', 'uptime-kuma']],
            ['name' => 'Plex', 'slug' => 'plex', 'tech' => null, 'terms' => ['plex']],
            ['name' => 'Portainer', 'slug' => 'portainer', 'tech' => null, 'terms' => ['portainer']],
        ];

        foreach ($products as $product) {
            Product::query()->updateOrCreate(
                ['slug' => $product['slug']],
                [...$product, 'active' => true],
            );
        }

        $email = (string) env('ADMIN_EMAIL', '');
        $password = (string) env('ADMIN_PASSWORD', '');

        if ($email !== '' && $password !== '') {
            User::query()->updateOrCreate(
                ['email' => $email],
                ['name' => 'Admin', 'password' => $password],
            );
        }
    }
}
