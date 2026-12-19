<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Post counts per artist, on every gallery card and artist page.
        Schema::table('images', function (Blueprint $table) {
            $table->index('artist_name');
        });

        // Tag -> posts lookups; the existing unique index starts with image_id.
        Schema::table('image_tag', function (Blueprint $table) {
            $table->index('tag_id');
        });
    }

    public function down(): void
    {
        Schema::table('image_tag', function (Blueprint $table) {
            $table->dropIndex(['tag_id']);
        });

        Schema::table('images', function (Blueprint $table) {
            $table->dropIndex(['artist_name']);
        });
    }
};
