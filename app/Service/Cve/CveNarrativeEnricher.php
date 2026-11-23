<?php

namespace App\Service\Cve;

use App\Models\CveEntry;
use Illuminate\Support\Facades\Log;
use Throwable;

class CveNarrativeEnricher
{
    public function __construct(
        private readonly CveNowClient $client,
        private readonly EntryDetailMapper $mapper,
        private readonly NarrativeRecord $narratives,
    ) {}

    /**
     * Fill English narratives that were stored before the detail text existed.
     */
    public function enrichMissing(): int
    {
        $updated = 0;

        CveEntry::query()->orderBy('id')->chunkById(50, function ($entries) use (&$updated): void {
            foreach ($entries as $entry) {
                if ($this->alreadyFetched($entry)) {
                    continue;
                }

                try {
                    $detail = $this->mapper->map(
                        $this->client->entry($entry->cve_id),
                        new LatestListEntry(
                            id: $entry->cve_id,
                            url: $entry->url,
                            title: $entry->title,
                            cvss: $entry->cvss === null ? null : (float) $entry->cvss,
                            productLabel: (string) ($entry->product_label ?? ''),
                        ),
                    );
                } catch (Throwable $exception) {
                    Log::warning('CVE narrative fetch failed.', [
                        'cve_id' => $entry->cve_id,
                        'error' => $exception->getMessage(),
                    ]);

                    continue;
                }

                $entry->narrative = $this->narratives->merge(
                    is_array($entry->narrative) ? $entry->narrative : null,
                    $detail->narrative,
                );
                $entry->save();
                $updated++;
            }
        });

        return $updated;
    }

    private function alreadyFetched(CveEntry $entry): bool
    {
        return is_array($entry->narrative) && ($entry->narrative['fetched'] ?? false) === true;
    }
}
