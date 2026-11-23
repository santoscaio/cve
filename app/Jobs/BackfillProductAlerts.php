<?php

namespace App\Jobs;

use App\Models\Product;
use App\Service\Cve\CveSyncService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class BackfillProductAlerts implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 1500;

    public int $tries = 2;

    public function __construct(public int $productId) {}

    public function uniqueId(): string
    {
        return (string) $this->productId;
    }

    /**
     * A killed worker must not block another attempt for a full day.
     */
    public function uniqueFor(): int
    {
        return 3600;
    }

    /**
     * The search stopped before it could finish. Put the product back in the queue.
     */
    public function failed(?Throwable $exception): void
    {
        Product::query()
            ->whereKey($this->productId)
            ->where('backfill_status', 'running')
            ->update(['backfill_status' => 'pending']);
    }

    public function handle(CveSyncService $sync): void
    {
        $product = Product::query()->find($this->productId);

        if ($product === null) {
            return;
        }

        $sync->backfill($product);
    }
}
