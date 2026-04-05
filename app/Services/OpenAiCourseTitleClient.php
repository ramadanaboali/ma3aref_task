<?php

namespace App\Services;

use App\Contracts\CourseTitleAiClient;
use App\Support\UserFacingMessage;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class OpenAiCourseTitleClient implements CourseTitleAiClient
{
    public function __construct(
        protected string $apiKey,
        protected string $model,
    ) {}

    public function generateTitles(string $category): array
    {
        $prompt = CourseTitlePrompt::forCategory($category);

        $response = OpenAiHttp::client($this->apiKey)->post(OpenAiHttp::chatCompletionsUrl(), [
            'model' => $this->model,
            'messages' => [
                ['role' => 'system', 'content' => 'You output only compact JSON.'],
                ['role' => 'user', 'content' => $prompt],
            ],
            'temperature' => 0.7,
            'max_tokens' => 4096,
        ]);

        if (! $response->successful()) {
            $url = OpenAiHttp::chatCompletionsUrl();
            Log::error('OpenAI API error', ['url' => $url, 'status' => $response->status(), 'body' => $response->body()]);

            throw new RuntimeException(UserFacingMessage::fromOpenAiHttp($response->status(), $response->body()));
        }

        $content = $response->json('choices.0.message.content');
        if (! is_string($content) || $content === '') {
            throw new RuntimeException('استجابة غير متوقعة من خدمة توليد العناوين.');
        }

        return CourseTitleJsonParser::parse($content);
    }
}
