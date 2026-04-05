<?php

namespace App\Models;

use App\Support\YoutubeDisplay;
use Illuminate\Database\Eloquent\Model;

class Playlist extends Model
{
    protected $fillable = [
        'youtube_playlist_id',
        'title',
        'description',
        'thumbnail_url',
        'item_count',
        'duration_seconds',
        'views_sum',
        'metrics_truncated',
        'channel_name',
        'category',
        'source_title',
    ];

    protected function casts(): array
    {
        return [
            'duration_seconds' => 'integer',
            'views_sum' => 'integer',
            'metrics_truncated' => 'boolean',
        ];
    }

    public function durationLabel(): ?string
    {
        if ($this->duration_seconds === null) {
            return null;
        }

        return YoutubeDisplay::formatDurationArabic((int) $this->duration_seconds);
    }

    public function viewsLabel(): ?string
    {
        if ($this->views_sum === null) {
            return null;
        }

        return YoutubeDisplay::formatViewsArabic((int) $this->views_sum);
    }

    /** متوسط طول الدرس (دقيقة) — مفيد لمقارنة «كثافة» الدورة. */
    public function avgMinutesPerLesson(): ?float
    {
        if (! $this->item_count || $this->duration_seconds === null || $this->item_count < 1) {
            return null;
        }

        return round(((int) $this->duration_seconds) / 60 / (int) $this->item_count, 1);
    }
}
