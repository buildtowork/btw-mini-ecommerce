<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Support;

use Transliterator;

/**
 * String helpers (URL slugs).
 */
final class Str
{
    public static function slug(string $value, int $maxLength = 180): string
    {
        $value = trim($value);
        if (class_exists(Transliterator::class)) {
            $transliterator = Transliterator::create('Any-Latin; Latin-ASCII');
            if ($transliterator !== null) {
                $value = (string) $transliterator->transliterate($value);
            }
        }
        $value = strtolower($value);
        $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
        $value = trim($value, '-');
        if (strlen($value) > $maxLength) {
            $value = rtrim(substr($value, 0, $maxLength), '-');
        }

        return $value;
    }
}
