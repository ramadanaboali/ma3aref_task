<?php

namespace App\Console\Commands;

use App\Models\Playlist;
use App\Services\YoutubePlaylistService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('playlists:refresh-metrics {--limit= : Max playlists to process}')]
#[Description('إعادة حساب مدة القائمة ومجموع مشاهدات الفيديوهات من YouTube API')]
class PlaylistsRefreshMetricsCommand extends Command
{
    public function handle(): int
    {
        $youtube = YoutubePlaylistService::fromConfig();
        $query = Playlist::query()->orderBy('id');
        $limit = $this->option('limit');
        if ($limit !== null && is_numeric($limit)) {
            $query->limit((int) $limit);
        }

        $rows = $query->get();
        $bar = $this->output->createProgressBar($rows->count());
        $bar->start();

        $ok = 0;
        foreach ($rows as $playlist) {
            try {
                $m = $youtube->computePlaylistExtendedMetrics(
                    $playlist->youtube_playlist_id,
                    $playlist->item_count
                );
                $playlist->update([
                    'duration_seconds' => $m['duration_seconds'],
                    'views_sum' => $m['views_sum'],
                    'metrics_truncated' => $m['metrics_truncated'],
                ]);
                $ok++;
            } catch (Throwable $e) {
                $this->newLine();
                $this->warn($playlist->youtube_playlist_id.': '.$e->getMessage());
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        $this->info("تم تحديث {$ok} من أصل {$rows->count()}.");

        return self::SUCCESS;
    }
}
