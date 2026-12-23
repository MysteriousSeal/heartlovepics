<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Per-post view counts (stats page top posts) looked up views by image
     * without an index, scanning the whole table once per post.
     */
    public function up(): void
    {
        Schema::table('image_view_events', function (Blueprint $table) {
            $table->index(['image_id', 'is_bot', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('image_view_events', function (Blueprint $table) {
            $table->dropIndex(['image_id', 'is_bot', 'created_at']);
        });
    }
};
