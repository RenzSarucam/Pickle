<?php

use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [\App\Http\Controllers\Auth\SessionController::class,'create'])->name('login');
    Route::post('/login', [\App\Http\Controllers\Auth\SessionController::class,'store']);
});
Route::middleware(['auth','active'])->group(function () {
    Route::get('/', \App\Livewire\Dashboard::class)->name('dashboard');
    Route::get('/open-play', \App\Livewire\Dashboard::class)->name('open-play');
    Route::get('/players', \App\Livewire\PlayerManager::class)->name('players');
    Route::get('/players/{player}', \App\Livewire\PlayerStatistics::class)->name('players.show');
    Route::get('/waiting-queue', \App\Livewire\QueuePage::class)->name('waiting-queue');
    Route::get('/leaderboard', \App\Livewire\Leaderboard::class)->name('leaderboard');
    Route::get('/statistics', \App\Livewire\Statistics::class)->name('statistics');
    Route::get('/game-history', \App\Livewire\GameHistory::class)->name('game-history');
    Route::get('/session-history', \App\Livewire\SessionHistory::class)->name('session-history');
    Route::get('/session-history/{session}', \App\Livewire\SessionDetails::class)->name('session-history.show');
    Route::get('/sessions/create', \App\Livewire\SessionCreator::class)->name('sessions.create');
    Route::get('/settings', \App\Livewire\SettingsManager::class)->name('settings');
    Route::get('/reports/sessions/{session}',[\App\Http\Controllers\ReportDownloadController::class,'session'])->name('reports.session');
    Route::get('/reports/leaderboard',[\App\Http\Controllers\ReportDownloadController::class,'leaderboard'])->name('reports.leaderboard');
    Route::get('/reports/players/{player}',[\App\Http\Controllers\ReportDownloadController::class,'player'])->name('reports.player');
    Route::post('/logout',[\App\Http\Controllers\Auth\SessionController::class,'destroy'])->name('logout');
});
