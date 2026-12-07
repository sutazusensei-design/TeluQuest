<?php

use App\Http\Controllers\Admin;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest:admin')->group(function () {
        Route::get('login', [Admin\AuthController::class, 'show'])->name('login');
        Route::post('login', [Admin\AuthController::class, 'login'])->name('login.attempt');
    });

    Route::middleware('auth:admin')->group(function () {
        Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        // Monster
        Route::get('monsters/trash', [Admin\MonsterController::class, 'trash'])->name('monsters.trash');
        Route::post('monsters/reorder', [Admin\MonsterController::class, 'reorder'])->name('monsters.reorder');
        Route::post('monsters/{id}/restore', [Admin\MonsterController::class, 'restore'])->name('monsters.restore');
        Route::delete('monsters/{id}/force', [Admin\MonsterController::class, 'forceDelete'])->name('monsters.force-delete');
        Route::post('monsters/{monster}/toggle', [Admin\MonsterController::class, 'toggle'])->name('monsters.toggle');
        Route::post('monsters/{monster}/reconvert', [Admin\MonsterController::class, 'reconvert'])->name('monsters.reconvert');
        Route::get('monsters/{monster}/model-status', [Admin\MonsterController::class, 'modelStatus'])->name('monsters.model-status');
        Route::resource('monsters', Admin\MonsterController::class);

        // Pemain
        Route::get('players/export', [Admin\PlayerController::class, 'export'])->name('players.export');
        Route::get('players', [Admin\PlayerController::class, 'index'])->name('players.index');
        Route::get('players/{player}', [Admin\PlayerController::class, 'show'])->name('players.show');
        Route::post('players/{player}/suspend', [Admin\PlayerController::class, 'suspend'])->name('players.suspend');
        Route::post('players/{player}/unsuspend', [Admin\PlayerController::class, 'unsuspend'])->name('players.unsuspend');
        Route::post('players/{player}/reset', [Admin\PlayerController::class, 'resetCollection'])->name('players.reset');
        Route::delete('players/{player}', [Admin\PlayerController::class, 'destroy'])->name('players.destroy');

        // Peta sebaran
        Route::get('heatmap', [Admin\HeatmapController::class, 'index'])->name('heatmap');
        Route::get('heatmap/data', [Admin\HeatmapController::class, 'data'])->name('heatmap.data');

        // Moderasi foto
        Route::get('photos', [Admin\PhotoController::class, 'index'])->name('photos.index');
        Route::post('photos/{photo}/hide', [Admin\PhotoController::class, 'hide'])->name('photos.hide');
        Route::post('photos/{photo}/unhide', [Admin\PhotoController::class, 'unhide'])->name('photos.unhide');
        Route::delete('photos/{photo}', [Admin\PhotoController::class, 'destroy'])->name('photos.destroy');

        // Bingkai & stiker
        Route::post('decorations/reorder', [Admin\DecorationController::class, 'reorder'])->name('decorations.reorder');
        Route::post('decorations/{decoration}/toggle', [Admin\DecorationController::class, 'toggle'])->name('decorations.toggle');
        Route::resource('decorations', Admin\DecorationController::class)->except('show');

        // Achievement & pengumuman
        Route::resource('achievements', Admin\AchievementController::class)->except('show');
        Route::post('announcements/{announcement}/toggle', [Admin\AnnouncementController::class, 'toggle'])->name('announcements.toggle');
        Route::resource('announcements', Admin\AnnouncementController::class)->except('show');
    });
});
