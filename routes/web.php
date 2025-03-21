<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LeagueController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\GameEventController;
use App\Http\Controllers\AdvertisementController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\StreamController;
use App\Http\Controllers\AIAssistantController;
use App\Http\Controllers\SocialMediaController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Authentication Routes
Auth::routes(['verify' => true]);

// Public Routes
Route::get('/', function () {
    return view('welcome');
});

// Protected Routes
Route::middleware(['auth', 'verified'])->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profile Routes
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // League Routes
    Route::resource('leagues', LeagueController::class);
    Route::prefix('leagues/{league}')->group(function () {
        Route::get('dashboard', [LeagueController::class, 'dashboard'])->name('leagues.dashboard');
        Route::get('settings', [LeagueController::class, 'settings'])->name('leagues.settings');
        Route::put('settings', [LeagueController::class, 'updateSettings'])->name('leagues.settings.update');
        Route::get('teams', [LeagueController::class, 'teams'])->name('leagues.teams');
        Route::get('schedule', [LeagueController::class, 'schedule'])->name('leagues.schedule');
        Route::get('statistics', [LeagueController::class, 'statistics'])->name('leagues.statistics');
        Route::post('sync', [LeagueController::class, 'sync'])->name('leagues.sync');
    });

    // Team Routes
    Route::resource('teams', TeamController::class);
    Route::prefix('teams/{team}')->group(function () {
        Route::get('statistics', [TeamController::class, 'statistics'])->name('teams.statistics');
        Route::get('players', [TeamController::class, 'players'])->name('teams.players');
        Route::post('sync', [TeamController::class, 'sync'])->name('teams.sync');
    });

    // Game Routes
    Route::resource('games', GameController::class);
    Route::prefix('games/{game}')->group(function () {
        Route::post('start', [GameController::class, 'start'])->name('games.start');
        Route::post('end', [GameController::class, 'end'])->name('games.end');
        Route::post('score', [GameController::class, 'updateScore'])->name('games.score');
        Route::post('period', [GameController::class, 'updatePeriod'])->name('games.period');
        Route::get('events', [GameController::class, 'events'])->name('games.events');
        Route::get('statistics', [GameController::class, 'statistics'])->name('games.statistics');
        Route::post('sync', [GameController::class, 'sync'])->name('games.sync');
        
        // Pay-per-view Routes
        Route::get('purchase', [GameController::class, 'showPurchase'])->name('games.purchase');
        Route::post('purchase', [GameController::class, 'purchase'])->name('games.process-purchase');
        Route::get('access', [GameController::class, 'checkAccess'])->name('games.check-access');
    });

    // Game Event Routes
    Route::prefix('games/{game}/events')->group(function () {
        Route::get('/', [GameEventController::class, 'index'])->name('events.index');
        Route::post('/', [GameEventController::class, 'store'])->name('events.store');
        Route::get('/{event}', [GameEventController::class, 'show'])->name('events.show');
        Route::put('/{event}', [GameEventController::class, 'update'])->name('events.update');
        Route::delete('/{event}', [GameEventController::class, 'destroy'])->name('events.destroy');
        Route::post('/{event}/highlight', [GameEventController::class, 'toggleHighlight'])->name('events.highlight');
        Route::get('/period/{period}', [GameEventController::class, 'period'])->name('events.period');
        Route::get('/export', [GameEventController::class, 'export'])->name('events.export');
    });

    // Advertisement Routes
    Route::resource('advertisements', AdvertisementController::class);
    Route::prefix('advertisements/{advertisement}')->group(function () {
        Route::get('metrics', [AdvertisementController::class, 'metrics'])->name('advertisements.metrics');
        Route::post('schedule/{game}', [AdvertisementController::class, 'scheduleForGame'])->name('advertisements.schedule');
        Route::post('impression', [AdvertisementController::class, 'recordImpression'])->name('advertisements.impression');
        Route::post('click', [AdvertisementController::class, 'recordClick'])->name('advertisements.click');
        Route::get('export', [AdvertisementController::class, 'export'])->name('advertisements.export');
    });

    // Subscription Management Routes
    Route::get('/subscriptions', [SubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::post('/subscriptions', [SubscriptionController::class, 'create'])->name('subscriptions.create');
    Route::post('/subscriptions/cancel', [SubscriptionController::class, 'cancel'])->name('subscriptions.cancel');
    Route::post('/subscriptions/resume', [SubscriptionController::class, 'resume'])->name('subscriptions.resume');
    Route::post('/subscriptions/change-plan', [SubscriptionController::class, 'changePlan'])->name('subscriptions.change-plan');
    
    // Payment Method Routes
    Route::post('/payment-methods', [SubscriptionController::class, 'storePaymentMethod'])->name('payment-methods.store');
    Route::post('/payment-methods/default', [SubscriptionController::class, 'setDefaultPaymentMethod'])->name('payment-methods.default');
    Route::delete('/payment-methods/{paymentMethod}', [SubscriptionController::class, 'removePaymentMethod'])->name('payment-methods.destroy');
    
    // Billing Portal Route
    Route::get('/billing-portal', [SubscriptionController::class, 'billingPortal'])->name('billing-portal');

    // Streaming Routes
    Route::prefix('streams')->group(function () {
        Route::get('games/{game}/url', [StreamController::class, 'getStreamUrl'])->name('streams.url');
        Route::get('games/{game}/playlist', [StreamController::class, 'streamPlaylist'])->name('streams.playlist');
        Route::get('games/{game}/{quality}/{segment}', [StreamController::class, 'streamSegment'])->name('streams.segment');
        Route::get('games/{game}/health', [StreamController::class, 'getHealth'])->name('streams.health');
        Route::post('games/{game}/recording/start', [StreamController::class, 'startRecording'])->name('streams.recording.start');
        Route::post('games/{game}/recording/stop', [StreamController::class, 'stopRecording'])->name('streams.recording.stop');
    });

    Route::get('games/{game}/stream', [GameController::class, 'showStream'])
        ->name('games.stream')
        ->middleware('stream.access');

    // AI Assistant Routes
    Route::prefix('ai-assistant')->middleware(['auth', 'verified'])->group(function () {
        Route::post('command', [AIAssistantController::class, 'processCommand'])->name('ai.command');
        Route::get('commands', [AIAssistantController::class, 'getCommands'])->name('ai.commands');
    });

    // Social Media Routes
    Route::prefix('social-media')->middleware(['auth', 'verified'])->group(function () {
        Route::get('platforms', [SocialMediaController::class, 'getPlatforms'])->name('social-media.platforms');
        Route::post('games/{game}/share', [SocialMediaController::class, 'shareGame'])->name('social-media.share-game');
        Route::post('highlights/{highlight}/share', [SocialMediaController::class, 'shareHighlight'])->name('social-media.share-highlight');
    });
});

// API Routes for WebSocket Updates
Route::prefix('api')->middleware(['auth:sanctum'])->group(function () {
    Route::post('games/{game}/score', [GameController::class, 'updateScore']);
    Route::post('games/{game}/period', [GameController::class, 'updatePeriod']);
    Route::post('games/{game}/events', [GameEventController::class, 'store']);
    Route::post('advertisements/{advertisement}/metrics', [AdvertisementController::class, 'updateMetrics']);
}); 