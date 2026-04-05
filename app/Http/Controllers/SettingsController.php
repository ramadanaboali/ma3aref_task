<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\ApiCredentialService;
use App\Services\OpenAiHttp;
use App\Support\UserFacingMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

class SettingsController extends Controller
{
    public function __construct(
        protected ApiCredentialService $credentials,
    ) {}

    public function edit(): View
    {
        return view('settings', [
            'groqSource' => $this->credentials->openaiKeySource(),
            'youtubeSource' => $this->credentials->youtubeKeySource(),
            'hasStoredGroq' => $this->hasStored(ApiCredentialService::OPENAI_KEY),
            'hasStoredYoutube' => $this->hasStored(ApiCredentialService::YOUTUBE_KEY),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'groq_api_key' => ['nullable', 'string', 'max:8192'],
            'youtube_api_key' => ['nullable', 'string', 'max:8192'],
        ]);

        Setting::setValue(ApiCredentialService::AI_PROVIDER, 'openai');

        // إن وُجد مفتاح جديد يُحفظ أولاً؛ «مسح» بدون قيمة جديدة فقط يُزيل من قاعدة البيانات (كان if/elseif يمنع الحفظ عند مسح+لصق جديد).
        if ($request->filled('groq_api_key')) {
            Setting::setValue(ApiCredentialService::OPENAI_KEY, $request->string('groq_api_key')->toString());
        } elseif ($request->boolean('clear_groq')) {
            Setting::forget(ApiCredentialService::OPENAI_KEY);
        }

        if ($request->filled('youtube_api_key')) {
            Setting::setValue(ApiCredentialService::YOUTUBE_KEY, $request->string('youtube_api_key')->toString());
        } elseif ($request->boolean('clear_youtube')) {
            Setting::forget(ApiCredentialService::YOUTUBE_KEY);
        }

        return redirect()->route('settings.edit')->with('status', 'تم حفظ الإعدادات.');
    }

    public function testGroq(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'groq_api_key' => ['nullable', 'string', 'max:8192'],
        ]);
        if ($validator->fails()) {
            return response()->json(['ok' => false, 'message' => 'تأكد من صحة البيانات.'], 422);
        }

        $key = $this->resolveTestKey($request->input('groq_api_key'), fn () => $this->credentials->openaiApiKey());
        if ($key === '') {
            return response()->json(['ok' => false, 'message' => 'أدخل مفتاح Groq أو احفظه في الإعدادات أولاً.'], 422);
        }

        $model = (string) config('services.openai.model');

        try {
            $response = OpenAiHttp::client($key)
                ->timeout(45)
                ->post(OpenAiHttp::chatCompletionsUrl(), [
                    'model' => $model,
                    'messages' => [
                        ['role' => 'user', 'content' => 'Reply with OK only.'],
                    ],
                    'max_tokens' => 16,
                ]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => 'تعذّر الاتصال. تحقق من الشبكة وحاول مجدداً.'], 500);
        }

        if (! $response->successful()) {
            return response()->json([
                'ok' => false,
                'message' => UserFacingMessage::fromOpenAiHttp($response->status(), $response->body()),
            ], 422);
        }

        return response()->json([
            'ok' => true,
            'message' => 'تم التحقق من المفتاح بنجاح.',
        ]);
    }

    public function testYoutube(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'youtube_api_key' => ['nullable', 'string', 'max:8192'],
        ]);
        if ($validator->fails()) {
            return response()->json(['ok' => false, 'message' => 'تأكد من صحة البيانات.'], 422);
        }

        $key = $this->resolveTestKey($request->input('youtube_api_key'), fn () => $this->credentials->youtubeApiKey());
        if ($key === '') {
            return response()->json(['ok' => false, 'message' => 'أدخل مفتاح يوتيوب أو احفظه في الإعدادات أولاً.'], 422);
        }

        try {
            $response = Http::timeout(30)->get('https://www.googleapis.com/youtube/v3/search', [
                'part' => 'snippet',
                'type' => 'video',
                'q' => 'test',
                'maxResults' => 1,
                'key' => $key,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => 'تعذّر الاتصال. تحقق من الشبكة وحاول مجدداً.'], 500);
        }

        if (! $response->successful()) {
            return response()->json([
                'ok' => false,
                'message' => UserFacingMessage::fromYoutubeTestBody($response->body()),
            ], 422);
        }

        return response()->json([
            'ok' => true,
            'message' => 'تم التحقق من مفتاح يوتيوب بنجاح.',
        ]);
    }

    protected function resolveTestKey(?string $fromRequest, callable $fallback): string
    {
        if (is_string($fromRequest) && trim($fromRequest) !== '') {
            return trim($fromRequest);
        }

        return trim($fallback());
    }

    protected function hasStored(string $key): bool
    {
        $v = Setting::getValue($key);

        return is_string($v) && trim($v) !== '';
    }
}
