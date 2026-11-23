<?php

namespace App\Service\Cve;

class ProductMatcher
{
    /**
     * @param  list<string>  $terms
     * @param  list<string>  $excludes
     */
    public function match(string $title, string $productLabel, array $terms, ?string $tech = null, array $excludes = []): ?string
    {
        $haystack = trim($title.' '.$productLabel);

        if ($this->excluded($haystack, $excludes)) {
            return null;
        }

        foreach ($terms as $term) {
            if ($this->contains($haystack, $term)) {
                return trim($term);
            }
        }

        if (is_string($tech) && $tech !== '' && $this->contains($haystack, $tech)) {
            return trim($tech);
        }

        return null;
    }

    /**
     * @param  list<string>  $excludes
     */
    public function excluded(string $text, array $excludes): bool
    {
        foreach ($excludes as $exclude) {
            if ($this->contains($text, $exclude)) {
                return true;
            }
        }

        return false;
    }

    private function contains(string $haystack, string $term): bool
    {
        $haystack = mb_strtolower($haystack);
        $term = mb_strtolower(trim($term));

        if ($term === '') {
            return false;
        }

        if (preg_match('/[\s-]/u', $term) === 1) {
            return str_contains($haystack, $term);
        }

        $pattern = '/(?<![\p{L}\p{N}.])'.preg_quote($term, '/').'(?![\p{L}])/u';

        return preg_match($pattern, $haystack) === 1;
    }
}
