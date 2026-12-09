<?php

namespace App\Service\Alerts;

use App\Models\Alert;
use App\Models\CveEntry;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class AlertService
{
    /**
     * Alerts for one product, newest first. Level and KEV narrow every page.
     *
     * @return LengthAwarePaginator<int, Alert>
     */
    public function forProduct(Product $product, ?string $level = null, bool $kev = false): LengthAwarePaginator
    {
        return Alert::query()
            ->with('cveEntry')
            ->where('product_id', $product->id)
            ->when($level !== null || $kev, function ($query) use ($level, $kev): void {
                $query->whereHas('cveEntry', function ($entry) use ($level, $kev): void {
                    if ($kev) {
                        $entry->where('kev', true);
                    }

                    $this->constrainScore($entry, $level);
                });
            })
            ->orderByDesc('alert_on')
            ->orderByDesc('id')
            ->paginate($this->perPage())
            ->withQueryString();
    }

    /**
     * CVSS scores for every alert of the product, used by the severity totals.
     *
     * @return Collection<int, mixed>
     */
    public function scores(Product $product): Collection
    {
        return CveEntry::query()
            ->whereIn('id', Alert::query()->where('product_id', $product->id)->select('cve_entry_id'))
            ->pluck('cvss');
    }

    /**
     * Limit the score to one CVSS band. Unknown values leave the query unchanged.
     */
    private function constrainScore(Builder $query, ?string $level): void
    {
        match ($level) {
            'critical' => $query->where('cvss', '>=', 9),
            'high' => $query->where('cvss', '>=', 7)->where('cvss', '<', 9),
            'medium' => $query->where('cvss', '>=', 4)->where('cvss', '<', 7),
            'low' => $query->where('cvss', '>', 0)->where('cvss', '<', 4),
            default => null,
        };
    }

    public function perPage(): int
    {
        $page = filter_var(config('cve.alerts_per_page'), FILTER_VALIDATE_INT);

        return $page !== false && $page >= 1 ? $page : 25;
    }
}
