<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/** OpenAI-compatible Chat Completions (official API, Groq, proxies). Optional OPENAI_ORGANIZATION / OPENAI_PROJECT in .env. */
class OpenAiHttp
{
    public static function baseUrl(): string
    {
        $url = trim((string) config('services.openai.base_url', 'https://api.openai.com/v1'));
        $url = rtrim($url, '/');
        $url = preg_replace('#/chat/completions/?$#i', '', $url) ?? $url;

        return rtrim($url, '/');
    }

    public static function chatCompletionsUrl(): string
    {
        return self::baseUrl().'/chat/completions';
    }

    /** @return array<string, string> */
    public static function headers(string $apiKey): array
    {
        $headers = [
            'Authorization' => 'Bearer '.trim($apiKey),
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];

        $org = config('services.openai.organization');
        if (is_string($org) && trim($org) !== '') {
            $headers['OpenAI-Organization'] = trim($org);
        }

        $proj = config('services.openai.project');
        if (is_string($proj) && trim($proj) !== '') {
            $headers['OpenAI-Project'] = trim($proj);
        }

        return $headers;
    }

    public static function client(string $apiKey): PendingRequest
    {
        return Http::timeout(120)
            ->connectTimeout(20)
            ->withHeaders(self::headers($apiKey));
    }
}
