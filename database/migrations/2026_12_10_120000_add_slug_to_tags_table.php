<?php

use App\Models\Tag;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tags', function (Blueprint $table) {
            $table->string('slug')->nullable()->after('name');
        });

        $taken = [];
        DB::table('tags')->orderBy('id')->get(['id', 'name'])->each(function ($tag) use (&$taken) {
            $slug = Tag::uniqueSlugFor($tag->name, fn (string $candidate) => isset($taken[$candidate]));
            $taken[$slug] = true;
            DB::table('tags')->where('id', $tag->id)->update(['slug' => $slug]);
        });

        Schema::table('tags', function (Blueprint $table) {
            $table->unique('slug');
        });
    }

    public function down(): void
    {
        Schema::table('tags', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};
