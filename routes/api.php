<?php

use App\Http\Controllers\Api\V1;
use Illuminate\Support\Facades\Route;

/*
| REST API untuk aplikasi Unity TeluQuest. Dokumentasi lengkap: /docs (Scribe).
*/
Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('auth/google', [V1\AuthController::class, 'google'])->middleware('throttle:10,1')->name('auth.google');
    Route::post('auth/register', [V1\PasswordAuthController::class, 'register'])->middleware('throttle:10,1')->name('auth.register');
    Route::post('auth/login', [V1\PasswordAuthController::class, 'login'])->middleware('throttle:10,1')->name('auth.login');

    Route::get('content/version', [V1\ContentController::class, 'version'])->name('content.version');
    Route::get('monsters', [V1\ContentController::class, 'monsters'])->name('monsters');
    Route::get('decorations', [V1\ContentController::class, 'decorations'])->name('decorations');
    Route::get('announcements', [V1\ContentController::class, 'announcements'])->name('announcements');

    Route::middleware(['auth:sanctum', 'player.active', 'throttle:120,1'])->group(function () {
        Route::post('auth/logout', [V1\AuthController::class, 'logout'])->name('auth.logout');
        Route::get('me', [V1\ProfileController::class, 'show'])->name('me');
        Route::get('me/captures', [V1\CaptureController::class, 'index'])->name('captures.index');
        Route::post('captures', [V1\CaptureController::class, 'store'])->middleware('throttle:30,1')->name('captures.store');
        Route::get('me/photos', [V1\PhotoController::class, 'index'])->name('photos.index');
        Route::post('photos', [V1\PhotoController::class, 'store'])->middleware('throttle:20,1')->name('photos.store');
        Route::delete('me/photos/{photo}', [V1\PhotoController::class, 'destroy'])->name('photos.destroy');
        Route::get('me/achievements', [V1\AchievementController::class, 'index'])->name('achievements');
    });
});
