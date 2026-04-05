<?php

namespace App\Http\Controllers;

use App\Services\AiCourseTitleService;
use App\Services\CourseDiscoveryService;
use App\Services\YoutubePlaylistService;
use App\Support\UserFacingMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Throwable;

class FetchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'categories' => ['required', 'string', 'max:10000'],
            'regenerate_titles' => ['sometimes', 'boolean'],
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => 'تأكد من إدخال التصنيفات في المربع.'], 422);
        }

        $lines = preg_split("/\r\n|\r|\n/", $request->input('categories')) ?: [];
        $categories = [];
        foreach ($lines as $line) {
            $t = trim((string) $line);
            if ($t !== '') {
                $categories[] = $t;
            }
        }

        if ($categories === []) {
            return response()->json(['message' => 'أدخل تصنيفاً واحداً على الأقل.'], 422);
        }

        try {
            $ai = AiCourseTitleService::fromConfig();
            $yt = YoutubePlaylistService::fromConfig();
        } catch (Throwable $e) {
            return response()->json(['message' => UserFacingMessage::fromThrowable($e)], 422);
        }

        $service = new CourseDiscoveryService($ai, $yt);
        $regenerateTitles = $request->boolean('regenerate_titles');

        try {
            $stats = $service->discover($categories, $regenerateTitles);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['message' => 'تعذّر إكمال العملية. حاول لاحقاً.'], 500);
        }

        return response()->json([
            'ok' => true,
            'stats' => $stats,
        ]);
    }
}
