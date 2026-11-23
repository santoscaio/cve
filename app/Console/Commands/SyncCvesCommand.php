<?php

namespace App\Console\Commands;

use App\Service\Cve\CveNarrativeEnricher;
use App\Service\Cve\CveSyncService;
use Illuminate\Console\Command;
use Throwable;

class SyncCvesCommand extends Command
{
    protected $signature = 'cve:sync {--if-needed : Run only when the 30-day import has not finished}';

    protected $description = 'Read cve.now/latest and store alerts for watched products';

    public function handle(CveSyncService $sync, CveNarrativeEnricher $narratives): int
    {
        try {
            $report = $sync->sync((bool) $this->option('if-needed'));
            $imported = $narratives->enrichMissing();
            $removed = $sync->purgeExcluded();
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        if ($report->skipped) {
            $this->info('Importação inicial já concluída.');
        } else {
            $this->info(sprintf(
                'Janela d-%d: %d página(s), %d entrada(s), %d alerta(s) novo(s).',
                $report->days,
                $report->pages,
                $report->scanned,
                $report->alertsCreated,
            ));
        }

        if ($imported > 0) {
            $this->info("Textos importados: {$imported}.");
        }

        if ($removed > 0) {
            $this->info("Alertas com termos excluídos removidos: {$removed}.");
        }

        return self::SUCCESS;
    }
}
