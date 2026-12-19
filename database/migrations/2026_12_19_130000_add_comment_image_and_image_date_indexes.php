<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Comment counts on every gallery card, and a post's own comments.
        Schema::table('comments', function (Blueprint $table) {
            $table->index('image_id');
        });

        // "Latest" feeds: read the newest posts directly instead of sorting them all.
        // Kept to one column on purpose: adding the visibility flags made SQLite
        // pick this index for the per-artist counts, which was slower overall.
        Schema::table('images', function (Blueprint $table) {
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('images', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
        });

        Schema::table('comments', function (Blueprint $table) {
            $table->dropIndex(['image_id']);
        });
    }
};
