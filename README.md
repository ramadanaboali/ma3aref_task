# Course Scraper

Small Laravel app: you enter categories → **Groq** generates course-style titles → **YouTube Data API** searches and saves playlists (up to **2 playlists per title**).

## Quick start

```bash
cd course-scraper
composer install
copy .env.example .env   # Linux/macOS: cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

Open **http://127.0.0.1:8000** in your browser.

## Configuration (once)

Set at least these in `.env`:

- **`OPENAI_API_KEY`** — Groq key (often starts with `gsk_`)
- **`OPENAI_BASE_URL`** — `https://api.groq.com/openai/v1`
- **`OPENAI_MODEL`** — e.g. `llama-3.3-70b-versatile`
- **`YOUTUBE_API_KEY`** — from [Google Cloud](https://console.cloud.google.com/) with YouTube Data API v3 enabled

You can also store keys in the app **Settings** page (they override `.env` when set).

## Usage

1. Home: enter categories (one per line), click **Start fetch**.
2. Playlists appear below; filter by category.

## Troubleshooting

Check `storage/logs/laravel.log`. Common issues: YouTube daily quota exhausted, or wrong Groq key / base URL.
