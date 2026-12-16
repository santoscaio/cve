<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // firstOrCreate keeps edited terms and exclusions across container restarts.
        Product::query()->firstOrCreate(
            ['slug' => 'php'],
            [
                'name' => 'PHP',
                'tech' => 'php',
                'terms' => ['php'],
                'excludes' => [],
                'active' => true,
            ],
        );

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
