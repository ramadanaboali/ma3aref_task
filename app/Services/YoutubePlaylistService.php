<?php

namespace App\Services;

use App\Support\UserFacingMessage;
use App\Support\YoutubeDisplay;
use App\Support\YoutubeQuotaHandler;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class YoutubePlaylistService
{
    /** حد أقصى لفيديوهات تُحسب منها المدة والمشاهدات (لتوفير الحصة والوقت). */
    public const MAX_VIDEOS_FOR_METRICS = 500;

    /** لكل عنوان دورة: طلب search واحد → أقصى قائمتين من YouTube (بسيط). */
    public const PLAYLISTS_PER_TITLE = 2;

    public function __construct(
        protected string $apiKey,
    ) {}

    public static function fromConfig(): self
    {
        $key = app(ApiCredentialService::class)->youtubeApiKey();
        if ($key === '') {
            throw new RuntimeException(UserFacingMessage::youtubeKeyMissing());
        }

        return new self($key);
    }

    /**
     * بحث تسلسلي واحد (للتوافق مع الاستدعاءات القديمة).
     *
     * @return list<array<string, mixed>>
     */
    public function searchPlaylists(string $query): array
    {
        $batch = $this->searchPlaylistsParallel([$query]);
        $rows = $batch['per_query'][0] ?? [];
        if ($batch['errors'] !== []) {
            throw new RuntimeException($batch['errors'][0]['message'] ?? UserFacingMessage::youtubeSearchFailed());
        }

        return $this->enrichPlaylistRows($rows);
    }

    /**
     * بحث متوازٍ لعدة استعلامات (أسرع من التسلسل).
     *
     * @param  list<string>  $queries
     * @return array{per_query: array<int, list<array<string, mixed>>>, errors: list<array{title: string, message: string}>, quota_exceeded: bool}
     */
    public function searchPlaylistsParallel(array $queries): array
    {
        $maxResults = self::PLAYLISTS_PER_TITLE;
        $queries = array_values($queries);
        if ($queries === []) {
            return ['per_query' => [], 'errors' => [], 'quota_exceeded' => false];
        }

        $batchSize = (int) config('services.youtube.search_batch_size', 8);
        $perQuery = [];
        $errors = [];
        $anyQuota = false;

        $chunks = array_chunk($queries, max(1, $batchSize), true);

        foreach ($chunks as $chunk) {
            $responses = Http::pool(function (Pool $pool) use ($chunk, $maxResults) {
                foreach ($chunk as $i => $q) {
                    $pool->as((string) $i)->timeout(120)->get('https://www.googleapis.com/youtube/v3/search', [
                        'part' => 'snippet',
                        'type' => 'playlist',
                        'q' => $q,
                        'maxResults' => $maxResults,
                        'key' => $this->apiKey,
                    ]);
                }
            });

            foreach ($chunk as $i => $title) {
                $response = $responses[(string) $i] ?? null;

                if ($response instanceof \Throwable) {
                    $errors[] = ['title' => $title, 'message' => $response->getMessage()];
                    $perQuery[$i] = [];

                    continue;
                }

                if (! $response->successful()) {
                    YoutubeQuotaHandler::markFromResponse($response);
                    if (YoutubeQuotaHandler::responseIndicatesQuotaExceeded($response)) {
                        $anyQuota = true;
                    } else {
                        Log::error('YouTube search error (pool)', ['body' => $response->body(), 'status' => $response->status()]);
                        $errors[] = ['title' => $title, 'message' => UserFacingMessage::youtubeSearchFailed()];
                    }
                    $perQuery[$i] = [];

                    continue;
                }

                $perQuery[$i] = $this->parseSearchItems($response->json('items', []));
            }
        }

        if ($anyQuota) {
            $errors[] = ['title' => '', 'message' => UserFacingMessage::youtubeQuota()];
        }

        ksort($perQuery);

        return ['per_query' => $perQuery, 'errors' => $errors, 'quota_exceeded' => $anyQuota];
    }

    /**
     * @param  list<array>  $items
     * @return list<array<string, mixed>>
     */
    protected function parseSearchItems(array $items): array
    {
        $out = [];

        foreach ($items as $item) {
            $pid = data_get($item, 'id.playlistId');
            if (! is_string($pid) || $pid === '') {
                continue;
            }

            $snippet = data_get($item, 'snippet', []);
            $thumbs = data_get($snippet, 'thumbnails', []);
            $thumbUrl = data_get($thumbs, 'high.url')
                ?? data_get($thumbs, 'medium.url')
                ?? data_get($thumbs, 'default.url');

            $out[] = [
                'youtube_playlist_id' => $pid,
                'title' => (string) data_get($snippet, 'title', ''),
                'description' => data_get($snippet, 'description'),
                'thumbnail_url' => is_string($thumbUrl) ? $thumbUrl : null,
                'channel_name' => data_get($snippet, 'channelTitle'),
            ];
        }

        return array_slice($out, 0, self::PLAYLISTS_PER_TITLE);
    }

    /**
     * يضيف item_count والمدة والمشاهدات؛ يحسب كل playlist_id مرة واحدة فقط.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    public function enrichPlaylistRows(array $rows): array
    {
        $rows = array_values($rows);
        if ($rows === []) {
            return [];
        }

        $ids = array_values(array_unique(array_column($rows, 'youtube_playlist_id')));
        $counts = $this->playlistItemCountsById($ids);
        $fetchExtended = (bool) config('services.youtube.fetch_extended_metrics', false);

        $metricsById = [];
        foreach ($ids as $pid) {
            $ic = $counts[$pid] ?? null;

            if (! $fetchExtended) {
                $metricsById[$pid] = [
                    'item_count' => $ic,
                    'duration_seconds' => null,
                    'views_sum' => null,
                    'metrics_truncated' => false,
                ];

                continue;
            }

            if ($ic === 0) {
                $metricsById[$pid] = [
                    'item_count' => 0,
                    'duration_seconds' => 0,
                    'views_sum' => 0,
                    'metrics_truncated' => false,
                ];

                continue;
            }

            if ($ic === null) {
                $metricsById[$pid] = [
                    'item_count' => null,
                    'duration_seconds' => null,
                    'views_sum' => null,
                    'metrics_truncated' => false,
                ];

                continue;
            }

            $m = $this->computePlaylistExtendedMetrics($pid, $ic);
            $metricsById[$pid] = [
                'item_count' => $ic,
                'duration_seconds' => $m['duration_seconds'],
                'views_sum' => $m['views_sum'],
                'metrics_truncated' => $m['metrics_truncated'],
            ];
        }

        $out = [];
        foreach ($rows as $row) {
            $pid = $row['youtube_playlist_id'];
            $meta = $metricsById[$pid] ?? [
                'item_count' => null,
                'duration_seconds' => null,
                'views_sum' => null,
                'metrics_truncated' => false,
            ];
            $out[] = array_merge($row, $meta);
        }

        return $out;
    }

    /**
     * @return array{duration_seconds: int|null, views_sum: int|null, metrics_truncated: bool}
     */
    public function computePlaylistExtendedMetrics(string $playlistId, ?int $playlistItemCount = null): array
    {
        $videoIds = [];
        $pageToken = null;

        do {
            $response = Http::timeout(120)->get('https://www.googleapis.com/youtube/v3/playlistItems', [
                'part' => 'snippet',
                'playlistId' => $playlistId,
                'maxResults' => 50,
                'pageToken' => $pageToken,
                'key' => $this->apiKey,
            ]);

            if (! $response->successful()) {
                YoutubeQuotaHandler::markFromResponse($response);
                if (! YoutubeQuotaHandler::responseIndicatesQuotaExceeded($response)) {
                    Log::warning('YouTube playlistItems', ['body' => $response->body(), 'status' => $response->status()]);
                }

                return [
                    'duration_seconds' => null,
                    'views_sum' => null,
                    'metrics_truncated' => false,
                ];
            }

            foreach ($response->json('items', []) as $item) {
                $vid = data_get($item, 'snippet.resourceId.videoId');
                if (is_string($vid) && $vid !== '') {
                    $videoIds[] = $vid;
                }
                if (count($videoIds) >= self::MAX_VIDEOS_FOR_METRICS) {
                    break 2;
                }
            }

            $pageToken = $response->json('nextPageToken');
        } while (is_string($pageToken) && $pageToken !== '');

        $videoIds = array_values(array_unique($videoIds));
        $usedCount = count($videoIds);

        $truncated = ($playlistItemCount !== null && $playlistItemCount > $usedCount)
            || ($playlistItemCount === null && $usedCount >= self::MAX_VIDEOS_FOR_METRICS);

        if ($videoIds === []) {
            return [
                'duration_seconds' => 0,
                'views_sum' => 0,
                'metrics_truncated' => $truncated,
            ];
        }

        $durationSeconds = 0;
        $viewsSum = 0;

        foreach (array_chunk($videoIds, 50) as $chunk) {
            $vResponse = Http::timeout(120)->get('https://www.googleapis.com/youtube/v3/videos', [
                'part' => 'contentDetails,statistics',
                'id' => implode(',', $chunk),
                'key' => $this->apiKey,
            ]);

            if (! $vResponse->successful()) {
                YoutubeQuotaHandler::markFromResponse($vResponse);
                if (! YoutubeQuotaHandler::responseIndicatesQuotaExceeded($vResponse)) {
                    Log::warning('YouTube videos.list', ['body' => $vResponse->body(), 'status' => $vResponse->status()]);
                }

                continue;
            }

            foreach ($vResponse->json('items', []) as $item) {
                $iso = data_get($item, 'contentDetails.duration');
                if (is_string($iso) && $iso !== '') {
                    $durationSeconds += YoutubeDisplay::iso8601DurationToSeconds($iso);
                }
                $vc = data_get($item, 'statistics.viewCount');
                if (is_numeric($vc)) {
                    $viewsSum += (int) $vc;
                }
            }
        }

        return [
            'duration_seconds' => $durationSeconds,
            'views_sum' => $viewsSum,
            'metrics_truncated' => $truncated,
        ];
    }

    /**
     * @param  list<string>  $playlistIds
     * @return array<string, int>
     */
    protected function playlistItemCountsById(array $playlistIds): array
    {
        $playlistIds = array_values(array_filter($playlistIds));
        if ($playlistIds === []) {
            return [];
        }

        $out = [];
        foreach (array_chunk($playlistIds, 50) as $chunk) {
            $response = Http::timeout(60)->get('https://www.googleapis.com/youtube/v3/playlists', [
                'part' => 'contentDetails',
                'id' => implode(',', $chunk),
                'key' => $this->apiKey,
            ]);

            if (! $response->successful()) {
                YoutubeQuotaHandler::markFromResponse($response);
                if (! YoutubeQuotaHandler::responseIndicatesQuotaExceeded($response)) {
                    Log::warning('YouTube playlists.list batch', ['body' => $response->body(), 'status' => $response->status()]);
                }

                continue;
            }

            foreach ($response->json('items', []) as $item) {
                $id = data_get($item, 'id');
                if (! is_string($id) || $id === '') {
                    continue;
                }
                $out[$id] = (int) data_get($item, 'contentDetails.itemCount', 0);
            }
        }

        return $out;
    }
}
