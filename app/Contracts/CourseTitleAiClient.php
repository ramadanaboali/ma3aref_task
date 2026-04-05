<?php

namespace App\Contracts;

interface CourseTitleAiClient
{
    /**
     * @return list<string>
     */
    public function generateTitles(string $category): array;
}
