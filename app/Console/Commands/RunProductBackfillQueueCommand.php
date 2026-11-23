<?php

namespace App\Console\Commands;

use App\Service\Cve\StaleBackfillLock;
use Illuminate\Console\Command;

class RunProductBackfillQueueCommand extends Command
{
    protected $signature = 'cve:backfill-queue {--release-only : Only clear a search interrupted by a restart}';

    protected $description = 'Run queued 30-day searches for newly registered products';

    public function handle(StaleBackfillLock $locks): int
    {
        $released = $locks->release();

        if ($released > 0) {
            $this->info("Tarefas interrompidas retomadas: {$released}.");
        }

        if ($this->option('release-only')) {
            return self::SUCCESS;
        }

        return $this->call('queue:work', [
            '--stop-when-empty' => true,
            '--max-time' => 540,
            '--timeout' => 1500,
            '--tries' => 2,
        ]);
    }
}
