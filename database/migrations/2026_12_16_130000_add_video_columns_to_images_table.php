<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A post is either an image post (file_path is the image) or a video post:
     * file_path/thumbnail_path then hold a poster frame, so every gallery,
     * share-preview and sitemap path keeps working unchanged.
     */
    public function up(): void
    {
        Schema::table('images', function (Blueprint $table) {
            $table->string('media_type', 10)->default('image')->after('file_path');
            $table->string('video_path')->nullable()->after('media_type');
            $table->string('video_source_path')->nullable()->after('video_path');
            $table->string('video_status', 12)->nullable()->after('video_source_path');
            $table->unsignedInteger('video_duration')->nullable()->after('video_status');
        });
    }

    public function down(): void
    {
        Schema::table('images', function (Blueprint $table) {
            $table->dropColumn(['media_type', 'video_path', 'video_source_path', 'video_status', 'video_duration']);
        });
    }
};
