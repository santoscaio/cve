<?php

namespace Database\Factories;

use App\Models\CveEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CveEntry>
 */
class CveEntryFactory extends Factory
{
    protected $model = CveEntry::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $year = fake()->numberBetween(2020, 2026);
        $number = fake()->unique()->numberBetween(10000, 999999);

        return [
            'cve_id' => sprintf('CVE-%d-%d', $year, $number),
            'title' => fake()->sentence(6),
            'url' => 'https://cve.now/CVE-'.$year.'-'.$number,
            'cvss' => fake()->randomFloat(1, 0, 10),
            'kev' => false,
            'product_label' => fake()->word(),
            'published_at' => now(),
            'excerpt' => fake()->sentence(),
        ];
    }
}
