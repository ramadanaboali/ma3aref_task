<?php

namespace App\Services;

use App\Models\Setting;

class ApiCredentialService
{
    public const OPENAI_KEY = 'openai_api_key';

    public const GEMINI_KEY = 'gemini_api_key';

    public const AI_PROVIDER = 'ai_provider';

    public const YOUTUBE_KEY = 'youtube_api_key';

    public function openaiApiKey(): string
    {
        return $this->resolve(self::OPENAI_KEY, fn () => (string) config('services.openai.api_key'));
    }

    public function youtubeApiKey(): string
    {
        return $this->resolve(self::YOUTUBE_KEY, fn () => (string) config('services.youtube.api_key'));
    }

    public function geminiApiKey(): string
    {
        return $this->resolve(self::GEMINI_KEY, fn () => (string) config('services.gemini.api_key'));
    }

    /**
     * @return 'openai'|'gemini'
     */
    public function aiProvider(): string
    {
        $db = Setting::getValue(self::AI_PROVIDER);
        if (is_string($db)) {
            $db = strtolower(trim($db));
            if ($db === 'gemini') {
                return 'gemini';
            }
            if ($db === 'openai') {
                return 'openai';
            }
        }

        $env = strtolower((string) config('services.ai.provider', 'openai'));

        return $env === 'gemini' ? 'gemini' : 'openai';
    }

    /**
     * @return 'database'|'env'
     */
    public function geminiKeySource(): string
    {
        return $this->source(self::GEMINI_KEY);
    }

    /**
     * @return 'database'|'env'
     */
    public function aiProviderSource(): string
    {
        $v = Setting::getValue(self::AI_PROVIDER);

        return (is_string($v) && trim($v) !== '') ? 'database' : 'env';
    }

    /**
     * @return 'database'|'env'
     */
    public function openaiKeySource(): string
    {
        return $this->source(self::OPENAI_KEY);
    }

    /**
     * @return 'database'|'env'
     */
    public function youtubeKeySource(): string
    {
        return $this->source(self::YOUTUBE_KEY);
    }

    protected function resolve(string $key, callable $default): string
    {
        $v = Setting::getValue($key);
        if (is_string($v) && trim($v) !== '') {
            return trim($v);
        }

        return trim($default());
    }

    protected function source(string $key): string
    {
        $v = Setting::getValue($key);

        return (is_string($v) && trim($v) !== '') ? 'database' : 'env';
    }
}
