<?php

namespace App\Services;

use App\Models\CategoryCourseTitle;
use App\Models\Playlist;
use App\Support\UserFacingMessage;
use App\Support\YoutubeQuotaHandler;
use Throwable;

class CourseDiscoveryService
{
    public function __construct(
        protected AiCourseTitleService $ai,
        protected YoutubePlaylistService $youtube,
    ) {}

    /**
     * @param  list<string>  $categories
     * @return array{categories: int, titles_generated: int, playlists_created: int, duplicates_skipped: int, categories_used_cached_titles: int, categories_called_ai_for_titles: int, youtube_quota_exceeded: bool, errors: list<string>}
     */
    public function discover(array $categories, bool $regenerateTitles = false): array
    {
        YoutubeQuotaHandler::reset();

        $stats = [
            'categories' => 0,
            'titles_generated' => 0,
            'playlists_created' => 0,
            'duplicates_skipped' => 0,
            'categories_used_cached_titles' => 0,
            'categories_called_ai_for_titles' => 0,
            'youtube_quota_exceeded' => false,
            'errors' => [],
        ];

        foreach ($categories as $category) {
            $category = trim($category);
            if ($category === '') {
                continue;
            }

            $stats['categories']++;

            try {
                $titles = $this->resolveTitlesForCategory($category, $regenerateTitles, $stats);
            } catch (Throwable $e) {
                $stats['errors'][] = '[ '.$category.' ] '.UserFacingMessage::fromThrowable($e);

                continue;
            }

            $stats['titles_generated'] += count($titles);

            $batch = $this->youtube->searchPlaylistsParallel($titles);

            if (! empty($batch['quota_exceeded'])) {
                $stats['youtube_quota_exceeded'] = true;
            }

            foreach ($batch['errors'] as $err) {
                if ($err['title'] === '') {
                    $stats['errors'][] = '[ '.$category.' ] '.$err['message'];
                } else {
                    $stats['errors'][] = '[ '.$category.' — '.$err['title'].' ] '.$err['message'];
                }
            }

            $rows = [];
            foreach ($titles as $i => $title) {
                foreach ($batch['per_query'][$i] ?? [] as $p) {
                    $p['source_title'] = $title;
                    $rows[] = $p;
                }
            }

            $rows = $this->youtube->enrichPlaylistRows($rows);

            $insert = $this->bulkInsertPlaylists($rows, $category);
            $stats['playlists_created'] += $insert['created'];
            $stats['duplicates_skipped'] += $insert['skipped'];
        }

        return $stats;
    }

    /**
     * @param  array<string, int|list<string>>  $stats
     * @return list<string>
     */
    protected function resolveTitlesForCategory(string $category, bool $regenerateTitles, array &$stats): array
    {
        $key = CategoryCourseTitle::cacheKey($category);

        if (! $regenerateTitles) {
            $cached = CategoryCourseTitle::query()->where('category_key', $key)->first();
            if ($cached !== null) {
                $stats['categories_used_cached_titles']++;
                /** @var array<int, mixed> $raw */
                $raw = $cached->titles;
                $titles = CourseTitleJsonParser::clampTitles($raw);
                if (count($raw) !== count($titles)) {
                    CategoryCourseTitle::query()->where('category_key', $key)->update([
                        'titles' => $titles,
                        'updated_at' => now(),
                    ]);
                }

                return $titles;
            }
        }

        $titles = $this->ai->generateCourseTitles($category);
        $titles = CourseTitleJsonParser::clampTitles($titles);

        CategoryCourseTitle::query()->updateOrCreate(
            ['category_key' => $key],
            ['titles' => $titles],
        );

        $stats['categories_called_ai_for_titles']++;

        return $titles;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array{created: int, skipped: int}
     */
    protected function bulkInsertPlaylists(array $rows, string $category): array
    {
        if ($rows === []) {
            return ['created' => 0, 'skipped' => 0];
        }

        $ids = array_unique(array_column($rows, 'youtube_playlist_id'));
        $existing = Playlist::query()
            ->whereIn('youtube_playlist_id', $ids)
            ->pluck('youtube_playlist_id')
            ->all();
        $existingSet = array_flip($existing);

        $seenInBatch = [];
        $now = now();
        $toInsert = [];
        $skipped = 0;

        foreach ($rows as $row) {
            $pid = $row['youtube_playlist_id'];
            if ($pid === '') {
                continue;
            }
            if (isset($existingSet[$pid]) || isset($seenInBatch[$pid])) {
                $skipped++;

                continue;
            }
            $seenInBatch[$pid] = true;

            $toInsert[] = [
                'youtube_playlist_id' => $pid,
                'title' => ($row['title'] !== '' && is_string($row['title'])) ? $row['title'] : (string) ($row['source_title'] ?? ''),
                'description' => $row['description'] ?? null,
                'thumbnail_url' => $row['thumbnail_url'] ?? null,
                'item_count' => $row['item_count'] ?? null,
                'duration_seconds' => $row['duration_seconds'] ?? null,
                'views_sum' => $row['views_sum'] ?? null,
                'metrics_truncated' => (bool) ($row['metrics_truncated'] ?? false),
                'channel_name' => isset($row['channel_name']) && is_string($row['channel_name']) ? $row['channel_name'] : null,
                'category' => $category,
                'source_title' => isset($row['source_title']) && is_string($row['source_title']) ? $row['source_title'] : null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $created = count($toInsert);

        foreach (array_chunk($toInsert, 150) as $chunk) {
            Playlist::query()->insert($chunk);
        }

        return ['created' => $created, 'skipped' => $skipped];
    }
}
