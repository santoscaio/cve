<?php

namespace App\Service\Dashboard;

use App\Models\Alert;
use App\Models\Product;
use App\Models\SyncState;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class DashboardService
{
    /**
     * @return array{
     *     days: list<string>,
     *     rows: list<array{product: Product, counts: array<string, int>, total: int}>,
     *     last_run_at: ?CarbonInterface
     * }
     */
    public function matrix(): array
    {
        $days = $this->days();
        $counts = Alert::query()
            ->selectRaw('product_id, alert_on, COUNT(*) as total')
            ->whereDate('alert_on', '>=', $days[0])
            ->whereDate('alert_on', '<=', $days[array_key_last($days)])
            ->groupBy('product_id', 'alert_on')
            ->get();

        $byProduct = [];

        foreach ($counts as $row) {
            $day = Carbon::parse($row->alert_on)->timezone(config('app.timezone'))->toDateString();
            $byProduct[(int) $row->product_id][$day] = (int) $row->total;
        }

        $rows = [];

        foreach (Product::query()->orderBy('name')->get() as $product) {
            $productCounts = [];
            $total = 0;

            foreach ($days as $day) {
                $value = $byProduct[$product->id][$day] ?? 0;
                $productCounts[$day] = $value;
                $total += $value;
            }

            $rows[] = [
                'product' => $product,
                'counts' => $productCounts,
                'total' => $total,
            ];
        }

        return [
            'days' => $days,
            'rows' => $rows,
            'last_run_at' => SyncState::query()->first()?->last_run_at,
        ];
    }

    /**
     * @return list<string>
     */
    private function days(): array
    {
        $today = Carbon::now(config('app.timezone'))->startOfDay();
        $days = [];

        for ($offset = 29; $offset >= 0; $offset--) {
            $days[] = $today->copy()->subDays($offset)->toDateString();
        }

        return $days;
    }
}
