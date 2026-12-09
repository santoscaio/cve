<?php

namespace App\Service\Cve;

use App\Models\Alert;
use App\Models\CveEntry;
use App\Models\Product;
use App\Models\SyncState;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

class CveSyncService
{
    private const MAX_PAGES = 500;

    public function __construct(
        private readonly CveNowClient $client,
        private readonly LatestMarkdownParser $parser,
        private readonly EntryDetailMapper $mapper,
        private readonly ProductMatcher $matcher,
        private readonly SyncWindow $window,
        private readonly NarrativeRecord $narratives,
    ) {}

    public function sync(bool $onlyIfUnbootstrapped = false): SyncReport
    {
        $state = SyncState::current();

        if ($onlyIfUnbootstrapped && $state->bootstrapped_at !== null) {
            return new SyncReport(skipped: true, days: 0, pages: 0, scanned: 0, alertsCreated: 0);
        }

        $range = $state->bootstrapped_at === null
            ? $this->window->initial()
            : $this->window->hourly();

        $products = Product::query()->active()->orderBy('name')->get();
        $walk = $this->walk($products, $range);

        $state->last_run_at = Carbon::now(config('app.timezone'));

        if ($state->bootstrapped_at === null) {
            $state->bootstrapped_at = Carbon::now(config('app.timezone'));
        }

        $state->save();

        return new SyncReport(
            skipped: false,
            days: $range->days,
            pages: $walk['pages'],
            scanned: $walk['scanned'],
            alertsCreated: $walk['created'],
        );
    }

    /**
     * Search the previous 10 days for one newly registered product.
     * Does not move the global sync clock.
     */
    public function backfill(Product $product): SyncReport
    {
        if (! $product->active) {
            if ($product->backfill_status === 'pending') {
                $product->forceFill(['backfill_status' => null])->save();
            }

            return new SyncReport(skipped: true, days: 0, pages: 0, scanned: 0, alertsCreated: 0);
        }

        $product->forceFill(['backfill_status' => 'running'])->save();
        $range = $this->window->registration();
        $walk = $this->walk(collect([$product]), $range);
        $product->forceFill(['backfill_status' => 'done'])->save();

        return new SyncReport(
            skipped: false,
            days: $range->days,
            pages: $walk['pages'],
            scanned: $walk['scanned'],
            alertsCreated: $walk['created'],
        );
    }

    /**
     * @param  Collection<int, Product>  $products
     * @return array{pages: int, scanned: int, created: int}
     */
    private function walk(Collection $products, SyncWindowRange $range): array
    {
        $url = CveNowClient::LATEST_URL;
        $seen = [];
        $pages = 0;
        $scanned = 0;
        $created = 0;

        while (! isset($seen[$url]) && $pages < self::MAX_PAGES) {
            $seen[$url] = true;
            $pages++;
            $page = $this->parser->parse($this->client->latestPage($url));
            $scanned += count($page->entries);
            $created += $this->collect($page->entries, $products, $range);

            if ($page->nextUrl === null) {
                break;
            }

            if ($page->cursorAt !== null && $page->cursorAt->lessThan($range->start)) {
                break;
            }

            $url = $page->nextUrl;
        }

        return [
            'pages' => $pages,
            'scanned' => $scanned,
            'created' => $created,
        ];
    }

    /**
     * @param  list<LatestListEntry>  $entries
     * @param  Collection<int, Product>  $products
     */
    private function collect(array $entries, Collection $products, SyncWindowRange $range): int
    {
        $created = 0;

        foreach ($entries as $entry) {
            $matched = [];

            foreach ($products as $product) {
                $terms = is_array($product->terms) ? $product->terms : [];
                $excludes = is_array($product->excludes) ? $product->excludes : [];
                $term = $this->matcher->match($entry->title, $entry->productLabel, $terms, $product->tech, $excludes);

                if ($term !== null) {
                    $matched[] = [$product, $term];
                }
            }

            if ($matched === []) {
                continue;
            }

            try {
                $detail = $this->mapper->map($this->client->entry($entry->id), $entry);
            } catch (Throwable $exception) {
                Log::warning('CVE entry fetch failed.', [
                    'cve_id' => $entry->id,
                    'error' => $exception->getMessage(),
                ]);

                continue;
            }

            if ($detail->publishedAt === null || ! $this->window->contains($detail->publishedAt, $range)) {
                continue;
            }

            $matched = array_values(array_filter(
                $matched,
                fn (array $pair): bool => ! $this->matcher->excluded(
                    $this->exclusionText($detail->title, $detail->productLabel, ['en' => $detail->narrative]),
                    is_array($pair[0]->excludes) ? $pair[0]->excludes : [],
                ),
            ));

            if ($matched === []) {
                continue;
            }

            $existing = CveEntry::query()->where('cve_id', $detail->id)->first();

            $record = CveEntry::query()->updateOrCreate(
                ['cve_id' => $detail->id],
                [
                    'title' => $detail->title,
                    'url' => $detail->url,
                    'cvss' => $detail->cvss,
                    'kev' => $detail->kev,
                    'product_label' => $detail->productLabel,
                    'published_at' => $detail->publishedAt,
                    'excerpt' => $detail->excerpt,
                    'narrative' => $this->narratives->merge(
                        is_array($existing?->narrative) ? $existing->narrative : null,
                        $detail->narrative,
                    ),
                ],
            );

            $alertOn = Carbon::parse($detail->publishedAt)->timezone(config('app.timezone'))->toDateString();

            foreach ($matched as [$product, $term]) {
                $alert = Alert::query()->firstOrCreate(
                    [
                        'product_id' => $product->id,
                        'cve_entry_id' => $record->id,
                    ],
                    [
                        'matched_term' => $term,
                        'alert_on' => $alertOn,
                    ],
                );

                if ($alert->wasRecentlyCreated) {
                    $created++;
                }
            }
        }

        return $created;
    }

    /**
     * Drop alerts whose text contains a term the product excludes.
     */
    public function purgeExcluded(): int
    {
        $removed = 0;

        Product::query()->orderBy('id')->each(function (Product $product) use (&$removed): void {
            $removed += $this->purgeProduct($product);
        });

        return $removed;
    }

    /**
     * Drop this product's alerts whose text contains one of its excluded words.
     */
    public function purgeProduct(Product $product): int
    {
        $excludes = is_array($product->excludes) ? $product->excludes : [];

        if ($excludes === []) {
            return 0;
        }

        $removed = 0;

        Alert::query()
            ->where('product_id', $product->id)
            ->with('cveEntry')
            ->orderBy('id')
            ->each(function (Alert $alert) use ($excludes, &$removed): void {
                $entry = $alert->cveEntry;

                if ($entry === null) {
                    return;
                }

                $text = $this->exclusionText(
                    (string) $entry->title,
                    (string) $entry->product_label,
                    is_array($entry->narrative) ? $entry->narrative : null,
                );

                if (! $this->matcher->excluded($text, $excludes)) {
                    return;
                }

                $alert->delete();
                $removed++;
            });

        return $removed;
    }

    /**
     * @param  array<string, mixed>|null  $narrative
     */
    private function exclusionText(string $title, string $productLabel, ?array $narrative): string
    {
        $english = is_array($narrative['en'] ?? null) ? $narrative['en'] : [];
        $parts = [$title, $productLabel];

        foreach (['title', 'summary', 'description', 'impact', 'fix'] as $key) {
            if (is_string($english[$key] ?? null)) {
                $parts[] = $english[$key];
            }
        }

        foreach ($english['conditions'] ?? [] as $condition) {
            if (is_string($condition)) {
                $parts[] = $condition;
            }
        }

        return implode("\n", $parts);
    }
}
