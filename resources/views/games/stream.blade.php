@extends('layouts.app')

@section('title', $game->homeTeam->name . ' vs ' . $game->awayTeam->name . ' - Live Stream')

@section('styles')
<link href="https://vjs.zencdn.net/8.10.0/video-js.css" rel="stylesheet" />
<style>
    .video-container {
        position: relative;
        width: 100%;
        max-width: 1280px;
        margin: 0 auto;
        background: #000;
        aspect-ratio: 16/9;
    }
    
    .quality-selector {
        position: absolute;
        top: 1rem;
        right: 1rem;
        z-index: 10;
        background: rgba(0, 0, 0, 0.7);
        padding: 0.5rem;
        border-radius: 0.5rem;
        color: white;
    }

    .stream-info {
        background: rgba(0, 0, 0, 0.7);
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 0.5rem;
        margin-top: 1rem;
    }

    .stream-error {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        background: rgba(0, 0, 0, 0.8);
        color: white;
        padding: 1rem 2rem;
        border-radius: 0.5rem;
        text-align: center;
    }
</style>
@endsection

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="mb-6">
        <h1 class="text-3xl font-bold">
            {{ $game->homeTeam->name }} vs {{ $game->awayTeam->name }}
        </h1>
        <p class="text-gray-600">
            {{ $game->league->name }} - {{ $game->scheduled_at->format('F j, Y g:i A') }}
        </p>
    </div>

    <div class="video-container" x-data="streamPlayer()">
        <video 
            id="stream-player"
            class="video-js vjs-big-play-centered"
            controls
            preload="auto"
            data-setup='{
                "fluid": true,
                "playbackRates": [0.5, 1, 1.5, 2],
                "html5": {
                    "hls": {
                        "enableLowInitialPlaylist": true,
                        "smoothQualityChange": true,
                        "overrideNative": true
                    }
                }
            }'
        >
            <p class="vjs-no-js">
                To view this video please enable JavaScript, and consider upgrading to a
                web browser that supports HTML5 video
            </p>
        </video>

        <template x-if="error">
            <div class="stream-error">
                <p x-text="error"></p>
                <button 
                    @click="retryStream"
                    class="mt-4 px-4 py-2 bg-blue-500 text-white rounded hover:bg-blue-600"
                >
                    Retry
                </button>
            </div>
        </template>

        <div class="stream-info flex justify-between items-center">
            <div>
                <span class="font-semibold">Quality:</span>
                <span x-text="currentQuality"></span>
            </div>
            <div>
                <span class="font-semibold">Viewers:</span>
                <span x-text="viewers"></span>
            </div>
            <div>
                <span class="font-semibold">Status:</span>
                <span x-text="status" :class="{
                    'text-green-400': status === 'healthy',
                    'text-yellow-400': status === 'warning',
                    'text-red-400': status === 'error'
                }"></span>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://vjs.zencdn.net/8.10.0/video.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/hls.js/1.5.7/hls.min.js"></script>
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('streamPlayer', () => ({
        player: null,
        error: null,
        currentQuality: '720p',
        viewers: 0,
        status: 'connecting',
        healthCheckInterval: null,

        async init() {
            try {
                // Initialize video.js player
                this.player = videojs('stream-player');

                // Get stream URL with token
                const response = await fetch(`/api/streams/games/{{ $game->id }}/url`);
                const data = await response.json();

                if (!response.ok) {
                    throw new Error(data.message || 'Failed to get stream URL');
                }

                // Load the stream
                this.player.src({
                    src: `${data.url}?token=${data.token}`,
                    type: 'application/x-mpegURL'
                });

                // Start health checks
                this.startHealthChecks();

                // Handle quality changes
                this.player.on('qualitySelected', (event, quality) => {
                    this.currentQuality = quality.label;
                });

                // Handle errors
                this.player.on('error', (error) => {
                    this.error = 'Stream playback error. Please try again.';
                });

            } catch (error) {
                this.error = error.message;
                console.error('Stream initialization error:', error);
            }
        },

        async startHealthChecks() {
            this.healthCheckInterval = setInterval(async () => {
                try {
                    const response = await fetch(`/api/streams/games/{{ $game->id }}/health`);
                    const health = await response.json();

                    this.viewers = health.viewers;
                    this.status = health.status;

                    if (health.status === 'error') {
                        this.error = 'Stream is currently unavailable';
                    } else {
                        this.error = null;
                    }
                } catch (error) {
                    console.error('Health check error:', error);
                }
            }, 5000);
        },

        async retryStream() {
            this.error = null;
            await this.init();
        },

        disconnect() {
            if (this.healthCheckInterval) {
                clearInterval(this.healthCheckInterval);
            }
            if (this.player) {
                this.player.dispose();
            }
        }
    }));
});
</script>
@endsection 