<?php

namespace App\Service\Alerts;

use App\Models\Alert;
use App\Models\CveEntry;
use App\Models\Product;
use App\Service\Cve\NarrativeRecord;
use App\Service\Translation\PortugueseTranslator;

class AlertNarrativeService
{
    public function __construct(
        private readonly PortugueseTranslator $translator,
        private readonly SeverityClassifier $severity,
        private readonly NarrativeRecord $narratives,
    ) {}

    /**
     * Bilingual detail for one alert. Null when the alert belongs to another product.
     *
     * @return array<string, mixed>|null
     */
    public function present(Product $product, Alert $alert, bool $portuguese = false): ?array
    {
        if ($alert->product_id !== $product->id) {
            return null;
        }

        $alert->loadMissing('cveEntry');
        $entry = $alert->cveEntry;

        if (! $entry instanceof CveEntry) {
            return null;
        }

        $stored = is_array($entry->narrative) ? $entry->narrative : [];
        $english = $this->narratives->normalize(is_array($stored['en'] ?? null) ? $stored['en'] : []);

        if ($english['title'] === '') {
            $english['title'] = trim($entry->title);
        }

        if ($portuguese) {
            $translated = $this->translate($stored, $english);

            if ($this->shouldRemember($stored, $translated)) {
                $this->narratives->remember($entry, $translated['stored']);
            }

            $portugueseView = $translated['view'];
        } else {
            $portugueseView = [
                'title' => null,
                'summary' => null,
                'description' => null,
                'impact' => null,
                'fix' => null,
                'conditions' => null,
            ];
        }

        return [
            'cve_id' => $entry->cve_id,
            'url' => $entry->url,
            'cvss' => $entry->cvss,
            'kev' => (bool) $entry->kev,
            'product_label' => $entry->product_label,
            'alert_on' => $alert->alert_on?->timezone(config('app.timezone'))->toDateString(),
            'matched_term' => $alert->matched_term,
            'level' => $this->severity->classify($entry->cvss),
            'pending' => ($stored['fetched'] ?? false) !== true,
            'en' => $this->forView($english),
            'pt' => $portugueseView,
        ];
    }

    /**
     * @param  array<string, mixed>  $stored
     * @param  array{title: string, summary: string, description: string, impact: string, fix: string, conditions: list<string>}  $english
     * @return array{stored: array<string, mixed>, view: array<string, string|null>}
     */
    private function translate(array $stored, array $english): array
    {
        $cached = is_array($stored['pt'] ?? null) ? $stored['pt'] : [];
        $storedPt = [
            'title' => $this->cachedText($cached['title'] ?? null),
            'summary' => $this->cachedText($cached['summary'] ?? null),
            'description' => $this->cachedText($cached['description'] ?? null),
            'impact' => $this->cachedText($cached['impact'] ?? null),
            'fix' => $this->cachedText($cached['fix'] ?? null),
            'conditions' => [],
        ];
        $view = [];

        foreach (['title', 'summary', 'description', 'impact', 'fix'] as $key) {
            $storedPt[$key] = $this->field($english[$key], $storedPt[$key]);
            $view[$key] = $english[$key] === '' ? '' : $storedPt[$key];
        }

        $cachedConditions = is_array($cached['conditions'] ?? null) ? $cached['conditions'] : [];
        $viewConditions = [];
        $failed = false;

        foreach ($english['conditions'] as $index => $condition) {
            $previous = $this->cachedText($cachedConditions[$index] ?? null);
            $translated = $this->field($condition, $previous);
            $storedPt['conditions'][] = $translated;

            if ($translated === null) {
                $failed = true;

                continue;
            }

            $viewConditions[] = $translated;
        }

        $view['conditions'] = $english['conditions'] === [] ? '' : ($failed ? null : implode("\n", $viewConditions));

        return [
            'stored' => $storedPt,
            'view' => $view,
        ];
    }

    private function field(string $english, ?string $cached): ?string
    {
        if ($english === '') {
            return '';
        }

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        return $this->translator->translate($english);
    }

    private function cachedText(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    /**
     * Persist Portuguese text that was translated on this request, including a partial result.
     *
     * @param  array<string, mixed>  $stored
     * @param  array{stored: array<string, mixed>, view: array<string, string|null>}  $portuguese
     */
    private function shouldRemember(array $stored, array $portuguese): bool
    {
        return ($stored['pt'] ?? null) != $portuguese['stored'];
    }

    /**
     * @param  array{title: string, summary: string, description: string, impact: string, fix: string, conditions: list<string>}  $english
     * @return array<string, string>
     */
    private function forView(array $english): array
    {
        return [
            'title' => $english['title'],
            'summary' => $english['summary'],
            'description' => $english['description'],
            'impact' => $english['impact'],
            'fix' => $english['fix'],
            'conditions' => implode("\n", $english['conditions']),
        ];
    }
}
