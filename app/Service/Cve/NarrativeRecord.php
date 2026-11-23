<?php

namespace App\Service\Cve;

use App\Models\CveEntry;

class NarrativeRecord
{
    /**
     * Keep a cached Portuguese translation when the English source did not change.
     *
     * @param  array<string, mixed>|null  $existing
     * @param  array<string, mixed>  $english
     * @return array<string, mixed>
     */
    public function merge(?array $existing, array $english): array
    {
        $english = $this->normalize($english);
        $payload = [
            'fetched' => true,
            'en' => $english,
        ];

        $previous = is_array($existing['en'] ?? null) ? $this->normalize($existing['en']) : null;

        if ($previous == $english && is_array($existing['pt'] ?? null)) {
            $payload['pt'] = $existing['pt'];
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $portuguese
     */
    public function remember(CveEntry $entry, array $portuguese): void
    {
        $narrative = is_array($entry->narrative) ? $entry->narrative : [];
        $narrative['pt'] = $portuguese;
        $entry->narrative = $narrative;
        $entry->save();
    }

    /**
     * @param  array<string, mixed>  $english
     * @return array{title: string, summary: string, description: string, impact: string, fix: string, conditions: list<string>}
     */
    public function normalize(array $english): array
    {
        $conditions = [];

        foreach ($english['conditions'] ?? [] as $condition) {
            $text = $this->text($condition);

            if ($text !== '') {
                $conditions[] = $text;
            }
        }

        return [
            'title' => $this->text($english['title'] ?? ''),
            'summary' => $this->text($english['summary'] ?? ''),
            'description' => $this->text($english['description'] ?? ''),
            'impact' => $this->text($english['impact'] ?? ''),
            'fix' => $this->text($english['fix'] ?? ''),
            'conditions' => $conditions,
        ];
    }

    private function text(mixed $value): string
    {
        if (! is_string($value)) {
            return '';
        }

        return trim(str_replace("\r\n", "\n", $value));
    }
}
