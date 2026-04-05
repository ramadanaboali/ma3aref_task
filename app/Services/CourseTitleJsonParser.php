<?php

namespace App\Services;

use RuntimeException;

final class CourseTitleJsonParser
{
    public const MIN_TITLES = 10;

    public const MAX_TITLES = 20;

    /**
     * يفرض حدّ المواصفات (10–20 عنواناً) على أي مصدر (كاش قديم، AI، إلخ).
     *
     * @param  array<int, mixed>  $titles
     * @return list<string>
     */
    public static function clampTitles(array $titles): array
    {
        $out = [];
        foreach ($titles as $t) {
            if (is_string($t)) {
                $t = trim($t);
                if ($t !== '') {
                    $out[] = $t;
                }
            }
        }

        $out = array_values(array_unique($out));

        return array_slice($out, 0, self::MAX_TITLES);
    }

    /**
     * @return list<string>
     */
    public static function parse(string $raw): array
    {
        $raw = trim($raw);
        $raw = preg_replace('/^```(?:json)?\s*/i', '', $raw) ?? $raw;
        $raw = preg_replace('/\s*```$/', '', $raw) ?? $raw;

        $decoded = json_decode($raw, true);
        if (! is_array($decoded) || ! isset($decoded['titles']) || ! is_array($decoded['titles'])) {
            throw new RuntimeException('AI did not return valid JSON with a "titles" array.');
        }

        $titles = [];
        foreach ($decoded['titles'] as $t) {
            if (is_string($t)) {
                $t = trim($t);
                if ($t !== '') {
                    $titles[] = $t;
                }
            }
        }

        $titles = array_values(array_unique($titles));

        if ($titles === []) {
            throw new RuntimeException('AI returned no usable titles.');
        }

        if (count($titles) < self::MIN_TITLES) {
            throw new RuntimeException('AI returned '.count($titles).' titles; the specification requires between 10 and 20 per category.');
        }

        return self::clampTitles($titles);
    }
}
