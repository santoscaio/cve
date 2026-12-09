<?php

namespace Database\Factories;

use App\Models\Alert;
use App\Models\CveEntry;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Alert>
 */
class AlertFactory extends Factory
{
    protected $model = Alert::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'cve_entry_id' => CveEntry::factory(),
            'matched_term' => 'php',
            'alert_on' => now(config('app.timezone'))->toDateString(),
        ];
    }
}
