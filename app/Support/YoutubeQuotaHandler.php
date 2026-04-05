<?php

namespace App\Support;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Log;

/**
 * تتبع تجاوز حصة YouTube وتقليل تكرار السجلات (مئات سطر ERROR لنفس السبب).
 */
final class YoutubeQuotaHandler
{
    private static bool $hit = false;

    private static bool $logged = false;

    public static function reset(): void
    {
        self::$hit = false;
        self::$logged = false;
    }

    public static function hit(): bool
    {
        return self::$hit;
    }

    public static function markFromResponse(?Response $response): void
    {
        if ($response === null || $response->successful()) {
            return;
        }

        if (self::responseIndicatesQuotaExceeded($response)) {
            self::$hit = true;
            self::logOnce();
        }
    }

    public static function responseIndicatesQuotaExceeded(Response $response): bool
    {
        if ($response->status() !== 403) {
            return false;
        }

        return str_contains($response->body(), 'quotaExceeded');
    }

    public static function logOnce(): void
    {
        if (self::$logged) {
            return;
        }

        self::$logged = true;
        Log::warning('YouTube Data API: quota exceeded (daily units). Further calls may fail until quota resets in Google Cloud Console.');
    }

}
