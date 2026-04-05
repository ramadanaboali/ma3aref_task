<?php

namespace App\Services;

use App\Contracts\CourseTitleAiClient;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class GeminiCourseTitleClient implements CourseTitleAiClient
{
    public function __construct(
        protected string $apiKey,
        protected string $model,
        protected string $baseUrl,
    ) {}

    public function generateTitles(string $category): array
    {
        $prompt = CourseTitlePrompt::forCategory($category);

        $url = rtrim($this->baseUrl, '/').'/models/'.rawurlencode($this->model).':generateContent';
        $url .= '?key='.rawurlencode($this->apiKey);

        $response = Http::timeout(120)
            ->connectTimeout(20)
            ->withHeaders(['Content-Type' => 'application/json'])
            ->post($url, [
                'contents' => [
                    [
                        'parts' => [['text' => 'You output only compact JSON. No markdown fences.'."\n\n".$prompt]],
                    ],
                ],
                'generationConfig' => [
                    'temperature' => 0.7,
                    'maxOutputTokens' => 8192,
                ],
            ]);

        if (! $response->successful()) {
            Log::error('Gemini API error', ['url' => $url, 'status' => $response->status(), 'body' => $response->body()]);

            throw new RuntimeException('Gemini API request failed: '.$response->body());
        }

        $text = $response->json('candidates.0.content.parts.0.text');
        if (! is_string($text) || $text === '') {
            $reason = $response->json('promptFeedback.blockReason');
            if (is_string($reason)) {
                throw new RuntimeException('Gemini blocked the prompt: '.$reason);
            }

            throw new RuntimeException('Unexpected Gemini response shape.');
        }

        return CourseTitleJsonParser::parse($text);
    }
}
