<?php

namespace App\Support;

use RuntimeException;

class BlindIndex
{
    /**
     * Compute a deterministic HMAC-SHA256 blind index after trimming,
     * lowercasing, and stripping internal whitespace.
     */
    public static function hash(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = preg_replace('/\s+/', '', strtolower(trim($value))) ?? '';

        if ($normalized === '') {
            return null;
        }

        $key = (string) (config('sakuhr.blind_index_key') ?: config('app.key'));

        if ($key === '') {
            throw new RuntimeException('Blind index key is not configured.');
        }

        return hash_hmac('sha256', $normalized, $key);
    }
}
