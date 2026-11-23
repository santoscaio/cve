<?php

namespace App\Service\Alerts;

use App\Models\Alert;
use App\Models\Product;
use Illuminate\Support\Collection;

class AlertService
{
    /**
     * @return Collection<int, Alert>
     */
    public function forProduct(Product $product): Collection
    {
        return Alert::query()
            ->with('cveEntry')
            ->where('product_id', $product->id)
            ->orderByDesc('alert_on')
            ->orderByDesc('id')
            ->get();
    }
}
