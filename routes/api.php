/*
|--------------------------------------------------------------------------
| Streaming Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum'])->prefix('streams')->group(function () {
    Route::post('games/{game}/start', [StreamController::class, 'startStream']);
    Route::post('games/{game}/stop', [StreamController::class, 'stopStream']);
    Route::get('games/{game}/status', [StreamController::class, 'getStreamStatus']);
    Route::get('games/{game}/url', [StreamController::class, 'getStreamUrl']);
    Route::get('games/{game}/health', [StreamController::class, 'getHealth']);
    Route::post('games/{game}/recording/start', [StreamController::class, 'startRecording']);
    Route::post('games/{game}/recording/stop', [StreamController::class, 'stopRecording']);
});

// Stream content routes (separate middleware for token validation)
Route::middleware(['auth:sanctum', 'stream.token'])->group(function () {
    Route::get('stream/{game}/playlist', [StreamController::class, 'streamPlaylist']);
    Route::get('stream/{game}/{quality}/{segment}', [StreamController::class, 'streamSegment']);
});

// Highlight Routes
Route::middleware(['auth:sanctum'])->prefix('highlights')->group(function () {
    Route::post('{highlight}/process', [HighlightController::class, 'process']);
    Route::post('{highlight}/export', [HighlightController::class, 'export']);
    Route::post('{highlight}/share', [HighlightController::class, 'share']);
});

// Highlight Webhook Routes (no auth required)
Route::prefix('webhooks/highlights')->group(function () {
    Route::post('processing/complete', [HighlightController::class, 'processingComplete']);
    Route::post('processing/failed', [HighlightController::class, 'processingFailed']);
});

// Event Detection Routes
Route::middleware(['auth:sanctum'])->prefix('games/{game}/event-detection')->group(function () {
    Route::post('start', [EventDetectionController::class, 'start']);
    Route::post('stop', [EventDetectionController::class, 'stop']);
    Route::get('status', [EventDetectionController::class, 'status']);
});

// Event Detection Webhook Routes (no auth required)
Route::prefix('webhooks/events')->group(function () {
    Route::post('detected', [EventDetectionController::class, 'handleDetectedEvent']);
    Route::post('detection-failed', [EventDetectionController::class, 'handleDetectionFailed']);
});

// AI Assistant Routes
Route::middleware(['auth:sanctum'])->prefix('ai-assistant')->group(function () {
    Route::post('command', [AIAssistantController::class, 'processCommand']);
    Route::get('commands', [AIAssistantController::class, 'getCommands']);
});

// Analytics Routes
Route::middleware(['auth:sanctum'])->prefix('analytics')->group(function () {
    Route::get('games/{game}', [AnalyticsController::class, 'getGameAnalytics']);
    Route::get('leagues/{league}', [AnalyticsController::class, 'getLeagueAnalytics']);
    Route::get('system', [AnalyticsController::class, 'getSystemMetrics']);
    Route::post('reports', [AnalyticsController::class, 'generateReport']);
    Route::post('reports/export', [AnalyticsController::class, 'exportReport']);
});

// Social Media Routes
Route::middleware(['auth:sanctum'])->group(function () {
    Route::post('games/{game}/share', [SocialMediaController::class, 'shareGame']);
    Route::post('highlights/{highlight}/share', [SocialMediaController::class, 'shareHighlight']);
    Route::get('posts/{post}/status', [SocialMediaController::class, 'getPostStatus']);
    Route::delete('posts/{post}', [SocialMediaController::class, 'deletePost']);
    Route::get('platforms', [SocialMediaController::class, 'getPlatforms']);
    Route::post('/games/{game}/highlights/{highlight}/social-posts', [SocialMediaController::class, 'createPost']);
    Route::get('/games/{game}/social-posts', [SocialMediaController::class, 'getPosts']);
    Route::get('/social-posts/{post}/status', [SocialMediaController::class, 'getPostStatus']);
    Route::patch('/social-posts/{post}/reschedule', [SocialMediaController::class, 'reschedulePost']);
    Route::delete('/social-posts/{post}', [SocialMediaController::class, 'deletePost']);
    Route::get('/games/{game}/social-stats', [SocialMediaController::class, 'getPlatformStats']);
});

// Ad Space Management Routes
Route::middleware(['auth:sanctum'])->group(function () {
    Route::apiResource('ad-spaces', AdSpaceController::class);
    
    // Additional Ad Space Routes
    Route::get('ad-spaces/{adSpace}/metrics', [AdSpaceController::class, 'metrics']);
    Route::get('ad-spaces/{adSpace}/current-placement', [AdSpaceController::class, 'currentPlacement']);
    Route::get('ad-spaces/{adSpace}/upcoming-placements', [AdSpaceController::class, 'upcomingPlacements']);
    Route::post('ad-spaces/{adSpace}/check-availability', [AdSpaceController::class, 'checkAvailability']);
});

// Ad Space Analytics Routes
Route::middleware(['auth:sanctum'])->group(function () {
    Route::prefix('ad-spaces/{adSpace}/analytics')->group(function () {
        Route::get('/', [AdSpaceAnalyticsController::class, 'index']);
        Route::get('/daily', [AdSpaceAnalyticsController::class, 'daily']);
        Route::get('/custom-report', [AdSpaceAnalyticsController::class, 'customReport']);
        Route::get('/audience', [AdSpaceAnalyticsController::class, 'audience']);
        Route::get('/engagement', [AdSpaceAnalyticsController::class, 'engagement']);
        Route::get('/performance', [AdSpaceAnalyticsController::class, 'performance']);
    });
});

// Ad Space Recommendation Routes
Route::middleware(['auth:sanctum'])->group(function () {
    Route::prefix('ad-space-recommendations')->group(function () {
        Route::post('/', [AdSpaceRecommendationController::class, 'getRecommendations']);
        Route::get('ad-spaces/{adSpace}', [AdSpaceRecommendationController::class, 'getAdSpaceRecommendations']);
        Route::get('ad-spaces/{adSpace}/optimizations', [AdSpaceRecommendationController::class, 'getOptimizationSuggestions']);
        Route::post('ad-spaces/{adSpace}/audience-match', [AdSpaceRecommendationController::class, 'getAudienceMatch']);
        Route::get('ad-spaces/{adSpace}/competition', [AdSpaceRecommendationController::class, 'getCompetitionAnalysis']);
    });
});

// Ad Space Targeting Routes
Route::middleware(['auth:sanctum'])->group(function () {
    Route::put('/ad-spaces/{adSpace}/targeting', [AdSpaceTargetingController::class, 'updateTargeting']);
    Route::get('/ad-spaces/{adSpace}/targeting', [AdSpaceTargetingController::class, 'getTargeting']);
    Route::post('/ad-spaces/{adSpace}/targeting/match', [AdSpaceTargetingController::class, 'checkUserMatch']);
    Route::post('/ad-spaces/targeting/matching', [AdSpaceTargetingController::class, 'getMatchingSpaces']);
});

// Caption Routes
Route::middleware(['auth:sanctum'])->group(function () {
    Route::post('/games/{game}/captions', [CaptionController::class, 'create']);
    Route::get('/games/{game}/captions', [CaptionController::class, 'list']);
    Route::get('/captions/{caption}/status', [CaptionController::class, 'getStatus']);
    Route::get('/captions/{caption}/download', [CaptionController::class, 'download']);
    Route::delete('/captions/{caption}', [CaptionController::class, 'delete']);
});

// Clip Download Routes
Route::middleware(['auth:sanctum'])->group(function () {
    Route::post('/highlights/{highlight}/download', [ClipDownloadController::class, 'requestDownload']);
    Route::get('/downloads', [ClipDownloadController::class, 'getDownloads']);
    Route::get('/downloads/stats', [ClipDownloadController::class, 'getStats']);
    Route::get('/downloads/{download}/status', [ClipDownloadController::class, 'getStatus']);
    Route::get('/downloads/{download}', [ClipDownloadController::class, 'download'])->name('api.clips.download');
    Route::delete('/downloads/{download}', [ClipDownloadController::class, 'cancelDownload']);
});

// Stream Health Monitoring Routes
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/games/{game}/health', [StreamHealthController::class, 'getHealth']);
    Route::get('/games/{game}/health/history', [StreamHealthController::class, 'getHealthHistory']);
    Route::get('/games/{game}/health/stats', [StreamHealthController::class, 'getHealthStats']);
    Route::get('/streams/active', [StreamHealthController::class, 'getActiveStreams']);
    Route::get('/streams/issues', [StreamHealthController::class, 'getStreamsWithIssues']);
});

// Advanced Analytics Routes
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/analytics/dashboard', [AdvancedAnalyticsController::class, 'getDashboard']);
    Route::get('/analytics/metric-types', [AdvancedAnalyticsController::class, 'getMetricTypes']);
    Route::get('/games/{game}/analytics', [AdvancedAnalyticsController::class, 'getGameAnalytics']);
    Route::post('/games/{game}/analytics/process', [AdvancedAnalyticsController::class, 'processGameAnalytics']);
    Route::get('/leagues/{league}/analytics', [AdvancedAnalyticsController::class, 'getLeagueAnalytics']);
}); 