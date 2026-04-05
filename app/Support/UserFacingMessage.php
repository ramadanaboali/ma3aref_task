<?php

namespace App\Support;

use Throwable;

/**
 * رسائل موجّهة للمستخدم النهائي (بدون تفاصيل تقنية للمطوّر).
 */
final class UserFacingMessage
{
    public static function aiKeyMissing(): string
    {
        return 'لم يُضبط مفتاح توليد العناوين. افتح الإعدادات وأدخل مفتاح Groq.';
    }

    public static function youtubeKeyMissing(): string
    {
        return 'لم يُضبط مفتاح يوتيوب. افتح الإعدادات وأدخل المفتاح.';
    }

    public static function youtubeQuota(): string
    {
        return 'انتهت حصة يوتيوب اليومية لهذا المفتاح. جرّب غداً أو قلّل عدد التصنيفات.';
    }

    public static function youtubeSearchFailed(): string
    {
        return 'تعذّر البحث في يوتيوب حالياً. حاول لاحقاً.';
    }

    public static function fromOpenAiHttp(int $status, string $body): string
    {
        $lower = strtolower($body);
        if (str_contains($lower, 'invalid_api_key') || str_contains($body, 'Incorrect API key')) {
            return 'مفتاح توليد العناوين غير صالح. تحقق من الإعدادات.';
        }
        if ($status === 401) {
            return 'لم يُقبل مفتاح توليد العناوين. راجع الإعدادات.';
        }
        if ($status === 429) {
            return 'طلبات كثيرة على خدمة توليد العناوين. انتظر قليلاً وحاول مجدداً.';
        }

        return 'تعذّر توليد العناوين حالياً. حاول لاحقاً.';
    }

    public static function fromThrowable(Throwable $e): string
    {
        $m = $e->getMessage();
        if (str_contains($m, 'invalid_api_key') || str_contains($m, 'Incorrect API key')) {
            return 'مفتاح توليد العناوين غير صالح. راجع صفحة الإعدادات.';
        }
        if (str_contains($m, 'not configured')) {
            return self::aiKeyMissing();
        }
        if (str_contains($m, 'YouTube API key is not configured')) {
            return self::youtubeKeyMissing();
        }
        if (
            str_contains($m, 'تعذّر')
            || str_contains($m, 'مفتاح توليد')
            || str_contains($m, 'استجابة غير متوقعة')
            || str_contains($m, 'لم يُضبط')
            || str_contains($m, 'لم يُقبل')
            || str_contains($m, 'طلبات كثيرة')
        ) {
            return $m;
        }

        return 'حدث خطأ أثناء توليد العناوين. حاول لاحقاً.';
    }

    public static function fromYoutubeTestBody(string $body): string
    {
        if (str_contains($body, 'quotaExceeded')) {
            return self::youtubeQuota();
        }

        return 'تعذّر التحقق من مفتاح يوتيوب. تأكد من المفتاح وتفعيل YouTube Data API.';
    }
}
