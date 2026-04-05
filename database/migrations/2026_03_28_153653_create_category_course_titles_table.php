<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('category_course_titles', function (Blueprint $table) {
            $table->id();
            $table->string('category_key', 64)->unique();
            $table->json('titles');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_course_titles');
    }
};
