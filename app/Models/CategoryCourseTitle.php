<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CategoryCourseTitle extends Model
{
    protected $table = 'category_course_titles';

    protected $fillable = [
        'category_key',
        'titles',
    ];

    protected function casts(): array
    {
        return [
            'titles' => 'array',
        ];
    }

    public static function cacheKey(string $category): string
    {
        return hash('sha256', mb_strtolower(trim($category)));
    }
}
