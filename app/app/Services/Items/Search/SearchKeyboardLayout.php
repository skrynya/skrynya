<?php

namespace App\Services\Items\Search;

/** Preserve the original query and try the counterpart of a single supported keyboard layout. */
final class SearchKeyboardLayout
{
    private const ENGLISH = "qwertyuiop[]asdfghjkl;'zxcvbnm,.";

    private const UKRAINIAN = 'йцукенгшщзхїфівапролджєячсмитьбю';

    /** @return list<string> */
    public static function variants(string $query): array
    {
        if (preg_match_all('/\p{L}/u', $query) < 3 || strpbrk($query, '%_\\') !== false) {
            return [$query];
        }
        $lower = mb_strtolower($query);
        $english = mb_str_split(self::ENGLISH);
        $ukrainian = mb_str_split(self::UKRAINIAN);

        if (strspn($lower, self::ENGLISH.'0123456789 -') === strlen($lower)) {
            $alternative = strtr($lower, array_combine($english, $ukrainian));
        } elseif (preg_match('/\A[а-щьюяєії0-9 \-]+\z/uD', $lower)) {
            $alternative = strtr($lower, array_combine($ukrainian, $english));
        } else {
            // Mixed scripts, literal wildcards and identifiers keep their original semantics.
            return [$query];
        }

        return $alternative === $lower ? [$query] : [$query, $alternative];
    }
}
