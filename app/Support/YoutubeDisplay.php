<?php

namespace App\Support;

use Carbon\CarbonInterval;

final class YoutubeDisplay
{
    public static function iso8601DurationToSeconds(string $iso): int
    {
        try {
            return (int) round(CarbonInterval::make($iso)->total('seconds'));
        } catch (\Throwable) {
            return 0;
        }
    }

    public static function formatDurationArabic(int $seconds): string
    {
        if ($seconds <= 0) {
            return '0 دقيقة';
        }

        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);
        $s = $seconds % 60;

        $parts = [];
        if ($h > 0) {
            $parts[] = $h.' '.($h === 1 ? 'ساعة' : 'ساعات');
        }
        if ($m > 0) {
            $parts[] = $m.' '.($m === 1 ? 'دقيقة' : 'دقائق');
        }
        if ($h === 0 && $m === 0 && $s > 0) {
            $parts[] = $s.' ثانية';
        }

        return $parts !== [] ? implode(' ', $parts) : '0 دقيقة';
    }

    public static function formatViewsArabic(int $n): string
    {
        if ($n >= 1_000_000_000) {
            return self::trimTrailingZero(round($n / 1_000_000_000, 1)).' مليار مشاهدة';
        }
        if ($n >= 1_000_000) {
            return self::trimTrailingZero(round($n / 1_000_000, 1)).' مليون مشاهدة';
        }
        if ($n >= 1_000) {
            return self::trimTrailingZero(round($n / 1_000, 1)).' ألف مشاهدة';
        }

        return number_format($n).' مشاهدة';
    }

    private static function trimTrailingZero(float|string $n): string
    {
        $s = is_float($n) ? (string) $n : $n;

        return rtrim(rtrim($s, '0'), '.');
    }
}
