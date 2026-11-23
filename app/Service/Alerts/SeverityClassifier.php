<?php

namespace App\Service\Alerts;

class SeverityClassifier
{
    /**
     * Qualitative CVSS band used in the alert list.
     *
     * @return array{key: string, label: string, badge: string, row: string}
     */
    public function classify(mixed $cvss): array
    {
        if ($cvss === null || $cvss === '') {
            return $this->level('unknown', 'Sem CVSS', 'bg-slate-700 text-slate-100', 'border-l-slate-500');
        }

        $score = (float) $cvss;

        if ($score >= 9.0) {
            return $this->level('critical', 'Crítico', 'bg-red-600 text-white', 'border-l-red-500');
        }

        if ($score >= 7.0) {
            return $this->level('high', 'Alto', 'bg-orange-500 text-slate-950', 'border-l-orange-400');
        }

        if ($score >= 4.0) {
            return $this->level('medium', 'Médio', 'bg-amber-300 text-slate-950', 'border-l-amber-300');
        }

        if ($score > 0) {
            return $this->level('low', 'Baixo', 'bg-sky-400 text-slate-950', 'border-l-sky-400');
        }

        return $this->level('none', 'Nenhum', 'bg-slate-600 text-slate-100', 'border-l-slate-500');
    }

    /**
     * @param  iterable<mixed>  $scores
     * @return array<string, int>
     */
    public function summarize(iterable $scores): array
    {
        $counts = [
            'critical' => 0,
            'high' => 0,
            'medium' => 0,
            'low' => 0,
            'none' => 0,
            'unknown' => 0,
        ];

        foreach ($scores as $score) {
            $counts[$this->classify($score)['key']]++;
        }

        return $counts;
    }

    /**
     * @return array{key: string, label: string, badge: string, row: string}
     */
    private function level(string $key, string $label, string $badge, string $row): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'badge' => $badge,
            'row' => $row,
        ];
    }
}
