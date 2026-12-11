<?php

use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\ReconcileController;
use App\Http\Controllers\ReleaseController;
use App\Http\Controllers\ReportDownloadController;
use App\Livewire\Dashboard;
use App\Livewire\GameHistory;
use App\Livewire\Leaderboard;
use App\Livewire\PlayerManager;
use App\Livewire\PlayerStatistics;
use App\Livewire\QueuePage;
use App\Livewire\SessionCreator;
use App\Livewire\SessionDetails;
use App\Livewire\SessionHistory;
use App\Livewire\SettingsManager;
use App\Livewire\Statistics;
use Illuminate\Support\Facades\Route;

Route::post('/internal/reconcile', ReconcileController::class)->middleware('throttle:30,1');

Route::middleware('guest')->group(function () {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store']);
});
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/app/release', ReleaseController::class)->name('app.release');
    Route::get('/', Dashboard::class)->name('dashboard');
    Route::get('/open-play', Dashboard::class)->name('open-play');
    Route::get('/players', PlayerManager::class)->name('players');
    Route::get('/players/{player}', PlayerStatistics::class)->name('players.show');
    Route::get('/waiting-queue', QueuePage::class)->name('waiting-queue');
    Route::get('/leaderboard', Leaderboard::class)->name('leaderboard');
    Route::get('/statistics', Statistics::class)->name('statistics');
    Route::get('/game-history', GameHistory::class)->name('game-history');
    Route::get('/session-history', SessionHistory::class)->name('session-history');
    Route::get('/session-history/{session}', SessionDetails::class)->name('session-history.show');
    Route::get('/sessions/create', SessionCreator::class)->name('sessions.create');
    Route::get('/settings', SettingsManager::class)->name('settings');
    Route::get('/reports/sessions/{session}', [ReportDownloadController::class, 'session'])->name('reports.session');
    Route::get('/reports/sessions/{session}/image', [ReportDownloadController::class, 'sessionImage'])->name('reports.session-image');
    Route::get('/reports/leaderboard', [ReportDownloadController::class, 'leaderboard'])->name('reports.leaderboard');
    Route::get('/reports/leaderboard/image', [ReportDownloadController::class, 'leaderboardImage'])->name('reports.leaderboard-image');
    Route::get('/reports/players/{player}', [ReportDownloadController::class, 'player'])->name('reports.player');
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');
});
