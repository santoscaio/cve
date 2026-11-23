<?php

namespace App\Service\Translation;

use Illuminate\Support\Facades\Http;
use Throwable;

class PortugueseTranslator
{
    /**
     * Translate English text to Portuguese. Null means the service was unavailable.
     */
    public function translate(string $text): ?string
    {
        $paragraphs = preg_split("/\n+/u", trim($text)) ?: [];
        $translated = [];

        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);

            if ($paragraph === '') {
                continue;
            }

            $parts = [];

            foreach ($this->chunks($paragraph) as $chunk) {
                $part = $this->request($chunk);

                if ($part === null) {
                    return null;
                }

                $parts[] = $part;
            }

            $translated[] = implode(' ', $parts);
        }

        return trim(implode("\n\n", $translated));
    }

    /**
     * @return list<string>
     */
    private function chunks(string $text): array
    {
        if (strlen($text) <= 450) {
            return [$text];
        }

        $sentences = preg_split('/(?<=[.!?])\s+/u', $text) ?: [$text];
        $chunks = [];
        $current = '';

        foreach ($sentences as $sentence) {
            foreach ($this->pieces($sentence) as $piece) {
                $candidate = $current === '' ? $piece : $current.' '.$piece;

                if ($current !== '' && strlen($candidate) > 450) {
                    $chunks[] = $current;
                    $current = $piece;

                    continue;
                }

                $current = $candidate;
            }
        }

        if ($current !== '') {
            $chunks[] = $current;
        }

        return $chunks;
    }

    /**
     * @return list<string>
     */
    private function pieces(string $sentence): array
    {
        if (strlen($sentence) <= 450) {
            return [$sentence];
        }

        $words = preg_split('/\s+/u', $sentence) ?: [$sentence];
        $pieces = [];
        $current = '';

        foreach ($words as $word) {
            if (strlen($word) > 450) {
                if ($current !== '') {
                    $pieces[] = $current;
                    $current = '';
                }

                $pieces[] = substr($word, 0, 450);

                continue;
            }

            $candidate = $current === '' ? $word : $current.' '.$word;

            if ($current !== '' && strlen($candidate) > 450) {
                $pieces[] = $current;
                $current = $word;

                continue;
            }

            $current = $candidate;
        }

        if ($current !== '') {
            $pieces[] = $current;
        }

        return $pieces;
    }

    private function request(string $text): ?string
    {
        $query = [
            'q' => $text,
            'langpair' => 'en|pt',
        ];
        $contact = config('cve.translation_contact');

        if (is_string($contact) && $contact !== '') {
            $query['de'] = $contact;
        }

        try {
            $response = Http::timeout(20)
                ->retry(2, 400)
                ->withUserAgent('CVE-Monitor')
                ->acceptJson()
                ->get('https://api.mymemory.translated.net/get', $query);
        } catch (Throwable) {
            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        $body = $response->json();
        $translated = is_array($body) ? ($body['responseData']['translatedText'] ?? null) : null;

        if ((int) (is_array($body) ? ($body['responseStatus'] ?? 0) : 0) !== 200 || ! is_string($translated)) {
            return null;
        }

        if (str_contains(strtoupper($translated), 'MYMEMORY WARNING')) {
            return null;
        }

        return trim($translated);
    }
}
