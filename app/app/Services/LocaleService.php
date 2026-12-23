<?php

namespace App\Services;

use LogicException;

final class LocaleService
{
    /** @return list<array{code: string, label: string, flag: string|null}> */
    public function available(): array
    {
        $configured = config('locales.available');
        if (! is_array($configured) || $configured === []) {
            throw new LogicException('Configure at least one available locale.');
        }

        $options = [];
        foreach ($configured as $code => $metadata) {
            if (! is_string($code) || ! preg_match('/^[a-zA-Z]{2,3}(?:[-_][a-zA-Z0-9]{2,8})*$/D', $code)
                || ! is_array($metadata) || ! is_string($metadata['label'] ?? null)
                || trim($metadata['label']) === '') {
                throw new LogicException('Invalid available locale configuration.');
            }

            $flag = $metadata['flag'] ?? null;
            if ($flag !== null && (! is_string($flag) || ! preg_match('/^[A-Z]{2}(?:-[A-Z0-9]{2,8})?$/D', $flag))) {
                throw new LogicException('Invalid locale flag configuration.');
            }

            $options[] = ['code' => $code, 'label' => $metadata['label'], 'flag' => $flag];
        }

        return $options;
    }

    /** @return list<string> */
    public function codes(): array
    {
        return array_column($this->available(), 'code');
    }

    public function resolve(mixed $preferred = null): string
    {
        $codes = $this->codes();

        foreach ([$preferred, config('app.locale'), config('app.fallback_locale')] as $candidate) {
            if (is_string($candidate) && in_array($candidate, $codes, true)) {
                return $candidate;
            }
        }

        return $codes[0];
    }
}
