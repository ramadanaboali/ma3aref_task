<?php

namespace App\Services;

use App\Contracts\CourseTitleAiClient;
use App\Support\UserFacingMessage;
use RuntimeException;

class AiCourseTitleService
{
    public function __construct(
        protected CourseTitleAiClient $client,
    ) {}

    public static function fromConfig(): self
    {
        $creds = app(ApiCredentialService::class);

        return new self(self::makeOpenAiClient($creds));
    }

    protected static function makeOpenAiClient(ApiCredentialService $creds): OpenAiCourseTitleClient
    {
        $key = $creds->openaiApiKey();
        if ($key === '') {
            throw new RuntimeException(UserFacingMessage::aiKeyMissing());
        }

        return new OpenAiCourseTitleClient(
            $key,
            (string) config('services.openai.model'),
        );
    }

    /**
     * @return list<string>
     */
    public function generateCourseTitles(string $category): array
    {
        return $this->client->generateTitles($category);
    }
}
