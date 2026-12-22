<?php

use App\Http\Controllers\Admin\AnalyticsApiController;
use App\Http\Controllers\Admin\ArtistApiController;
use App\Http\Controllers\Admin\CommentApiController;
use App\Http\Controllers\Admin\ImageApiController;
use App\Http\Controllers\Admin\JournalApiController;
use App\Http\Controllers\Admin\ParodyApiController;
use App\Http\Controllers\Admin\TagApiController;
use Illuminate\Support\Facades\Route;

Route::middleware(['throttle:admin-api', 'admin.api'])->prefix('admin')->group(function () {
    Route::get('/tags', [TagApiController::class, 'index'])->name('api.admin.tags.index');
    Route::delete('/tags/{name}', [TagApiController::class, 'destroy'])
        ->where('name', '.*')
        ->name('api.admin.tags.destroy');
    Route::get('/images', [ImageApiController::class, 'index'])->name('api.admin.images.index');
    Route::get('/images/{idOrSlug}', [ImageApiController::class, 'show'])->name('api.admin.images.show');
    Route::patch('/images/{image:slug}', [ImageApiController::class, 'update'])->name('api.admin.images.update');
    Route::post('/images/{idOrSlug}/comments', [CommentApiController::class, 'store'])->name('api.admin.images.comments.store');
    Route::get('/comments', [CommentApiController::class, 'index'])->name('api.admin.comments.index');
    Route::get('/comments/{comment}', [CommentApiController::class, 'show'])
        ->whereNumber('comment')
        ->name('api.admin.comments.show');
    Route::patch('/comments/{comment}', [CommentApiController::class, 'update'])
        ->whereNumber('comment')
        ->name('api.admin.comments.update');
    Route::delete('/comments/{comment}', [CommentApiController::class, 'destroy'])
        ->whereNumber('comment')
        ->name('api.admin.comments.destroy');
    Route::get('/artists/{name}', [ArtistApiController::class, 'show'])
        ->where('name', '.*')
        ->name('api.admin.artists.show');
    Route::patch('/artists/{name}', [ArtistApiController::class, 'update'])
        ->where('name', '.*')
        ->name('api.admin.artists.update');
    Route::patch('/parodies/{name}', [ParodyApiController::class, 'update'])
        ->where('name', '.*')
        ->name('api.admin.parodies.update');
    Route::get('/analytics', [AnalyticsApiController::class, 'index'])->name('api.admin.analytics.index');
    Route::get('/journals', [JournalApiController::class, 'index'])->name('api.admin.journals.index');
    Route::get('/journals/{journal}', [JournalApiController::class, 'show'])
        ->whereNumber('journal')
        ->name('api.admin.journals.show');
    Route::post('/journals', [JournalApiController::class, 'store'])->name('api.admin.journals.store');
    Route::patch('/journals/{journal}', [JournalApiController::class, 'update'])
        ->whereNumber('journal')
        ->name('api.admin.journals.update');
    Route::delete('/journals/{journal}', [JournalApiController::class, 'destroy'])
        ->whereNumber('journal')
        ->name('api.admin.journals.destroy');
});
