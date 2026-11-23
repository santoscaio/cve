<?php

namespace App\Service\Cve;

use Carbon\Carbon;

class EntryDetailMapper
{
    /**
     * @param  array<string, mixed>  $json
     */
    public function map(array $json, LatestListEntry $fallback): CveDetail
    {
        $id = is_string($json['id'] ?? null) && $json['id'] !== '' ? $json['id'] : $fallback->id;
        $title = is_string($json['title'] ?? null) && $json['title'] !== '' ? $json['title'] : $fallback->title;
        $url = is_string($json['url'] ?? null) && $json['url'] !== '' ? $json['url'] : $fallback->url;
        $publishedAt = null;

        if (is_string($json['publishedAt'] ?? null) && $json['publishedAt'] !== '') {
            $publishedAt = Carbon::parse($json['publishedAt']);
        }

        $product = $json['product'] ?? null;
        $productLabel = $fallback->productLabel;

        if (is_array($product)) {
            $full = $product['full'] ?? $product['short'] ?? null;

            if (is_string($full) && $full !== '') {
                $productLabel = $full;
            }
        } elseif (is_string($product) && $product !== '') {
            $productLabel = $product;
        }

        return new CveDetail(
            id: $id,
            title: $title,
            url: $url,
            cvss: $this->cvss($json, $fallback),
            kev: $this->kev($json),
            publishedAt: $publishedAt,
            productLabel: $productLabel,
            excerpt: trim($fallback->title.' '.$fallback->productLabel),
            narrative: $this->narrative($json, $title),
        );
    }

    /**
     * English text shown in the alert modal. Portuguese is translated later.
     *
     * @param  array<string, mixed>  $json
     * @return array{title: string, summary: string, description: string, impact: string, fix: string, conditions: list<string>}
     */
    private function narrative(array $json, string $title): array
    {
        $summary = $json['summary'] ?? null;
        $context = is_array($json['context'] ?? null) ? $json['context'] : [];
        $impact = is_array($context['impact'] ?? null) ? $context['impact'] : [];
        $fix = is_array($context['fix'] ?? null) ? $context['fix'] : [];
        $conditions = [];

        foreach ($context['conditions'] ?? [] as $condition) {
            if (is_array($condition) && is_string($condition['text'] ?? null)) {
                $conditions[] = trim($condition['text']);
            }
        }

        return [
            'title' => $title,
            'summary' => $this->text(is_array($summary) ? ($summary['text'] ?? null) : $summary),
            'description' => $this->text($json['originalDescription'] ?? null),
            'impact' => $this->text($impact['text'] ?? null),
            'fix' => $this->fix($fix),
            'conditions' => array_values(array_filter($conditions, fn (string $condition): bool => $condition !== '')),
        ];
    }

    /**
     * @param  array<string, mixed>  $fix
     */
    private function fix(array $fix): string
    {
        $parts = [];
        $workaround = $this->text($fix['workaround'] ?? null);

        if ($workaround !== '') {
            $parts[] = $workaround;
        }

        $versions = [];

        foreach ($fix['versions'] ?? [] as $version) {
            if (is_string($version) && trim($version) !== '') {
                $versions[] = trim($version);
            } elseif (is_array($version) && is_string($version['version'] ?? null) && trim($version['version']) !== '') {
                $versions[] = trim($version['version']);
            }
        }

        if ($versions !== []) {
            $parts[] = implode(', ', $versions);
        }

        return implode("\n", $parts);
    }

    private function text(mixed $value): string
    {
        if (! is_string($value)) {
            return '';
        }

        return trim(str_replace("\r\n", "\n", $value));
    }

    /**
     * @param  array<string, mixed>  $json
     */
    private function cvss(array $json, LatestListEntry $fallback): ?float
    {
        $severity = $json['severity'] ?? null;

        if (is_array($severity) && is_numeric($severity['cvss'] ?? null)) {
            return (float) $severity['cvss'];
        }

        $scores = $json['scores'] ?? null;

        if (is_array($scores)) {
            foreach ($scores as $score) {
                if (is_array($score) && is_numeric($score['cvss'] ?? null)) {
                    return (float) $score['cvss'];
                }
            }
        }

        return $fallback->cvss;
    }

    /**
     * @param  array<string, mixed>  $json
     */
    private function kev(array $json): bool
    {
        $exploitation = $json['exploitation'] ?? null;

        if (! is_array($exploitation)) {
            return false;
        }

        return $exploitation['kev'] !== null && $exploitation['kev'] !== false && $exploitation['kev'] !== '';
    }
}
