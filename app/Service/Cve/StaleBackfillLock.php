<?php

namespace App\Service\Cve;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StaleBackfillLock
{
    /**
     * A restarted sync container leaves the previous search reserved and the scheduler lock held.
     */
    public function release(): int
    {
        $released = DB::table('jobs')->whereNotNull('reserved_at')->update([
            'reserved_at' => null,
            'attempts' => 0,
        ]);

        if (Schema::hasTable('cache_locks')) {
            DB::table('cache_locks')->where('key', 'like', '%schedule-%')->delete();
        }

        return $released;
    }
}
