<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Who made each view: true for a bot, false for a person's browser, null when
     * unknown (views added by the engagement commands, or older ones that
     * view-events:classify could not match to a logged visit).
     */
    public function up(): void
    {
        Schema::table('image_view_events', function (Blueprint $table) {
            $table->boolean('is_bot')->nullable()->after('image_id');
            $table->index(['is_bot', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('image_view_events', function (Blueprint $table) {
            $table->dropIndex(['is_bot', 'created_at']);
            $table->dropColumn('is_bot');
        });
    }
};
