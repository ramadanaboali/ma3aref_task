<?php

namespace App\Services;

final class CourseTitlePrompt
{
    public static function forCategory(string $category): string
    {
        return <<<PROMPT
You help curate educational YouTube learning paths. For the subject area "{$category}", propose between 10 and 20 inclusive distinct, realistic course or playlist title ideas that people would search for on YouTube (short phrases, no numbering). You must output at least 10 titles and at most 20.

Respond with ONLY valid JSON: {"titles": ["...", "..."]}
PROMPT;
    }
}
