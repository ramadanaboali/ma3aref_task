<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('playlists', function (Blueprint $table) {
            $table->unsignedBigInteger('duration_seconds')->nullable()->after('item_count');
            $table->unsignedBigInteger('views_sum')->nullable()->after('duration_seconds');
            $table->boolean('metrics_truncated')->default(false)->after('views_sum');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('playlists', function (Blueprint $table) {
            $table->dropColumn(['duration_seconds', 'views_sum', 'metrics_truncated']);
        });
    }
};
