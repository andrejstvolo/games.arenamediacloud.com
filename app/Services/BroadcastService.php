<?php

namespace App\Services;

use Exception;

class BroadcastService {
    private $gamesFile = __DIR__ . '/../../data/games.json';
    private $antMediaServerUrl;
    private $antMediaApiKey;

    public function __construct() {
        $this->antMediaServerUrl = $_ENV['ANT_MEDIA_SERVER_URL'] ?? '';
        $this->antMediaApiKey = $_ENV['ANT_MEDIA_API_KEY'] ?? '';
    }

    /**
     * Get all active games
     */
    public function getActiveGames(): array {
        $games = $this->loadGames();
        return array_filter($games['games'], function($game) {
            return $game['status'] === 'live';
        });
    }

    /**
     * Get all upcoming games
     */
    public function getUpcomingGames(): array {
        $games = $this->loadGames();
        return array_filter($games['games'], function($game) {
            return $game['status'] === 'scheduled';
        });
    }

    /**
     * Create a new game
     */
    public function createGame(array $gameData): bool {
        $games = $this->loadGames();
        
        // Generate new game ID
        $gameData['id'] = 'game_' . (count($games['games']) + 1);
        $gameData['status'] = 'scheduled';
        $gameData['stream_key'] = $this->generateStreamKey();
        $gameData['broadcast_urls'] = [
            'youtube' => '',
            'facebook' => '',
            'twitch' => ''
        ];
        $gameData['overlays'] = [
            'score_bug' => true,
            'player_lineup' => true,
            'team_stats' => true
        ];
        $gameData['issues'] = [];
        $gameData['highlights'] = [];
        $gameData['analytics'] = [
            'peak_viewers' => 0,
            'average_viewers' => 0,
            'total_watch_time' => 0,
            'engagement_rate' => 0
        ];

        $games['games'][] = $gameData;
        
        return $this->saveGames($games);
    }

    /**
     * Update game status
     */
    public function updateGameStatus(string $gameId, string $status): bool {
        $games = $this->loadGames();
        
        foreach ($games['games'] as &$game) {
            if ($game['id'] === $gameId) {
                $game['status'] = $status;
                break;
            }
        }
        
        return $this->saveGames($games);
    }

    /**
     * Update game score
     */
    public function updateScore(string $gameId, int $homeScore, int $awayScore): bool {
        $games = $this->loadGames();
        
        foreach ($games['games'] as &$game) {
            if ($game['id'] === $gameId) {
                $game['home_team']['score'] = $homeScore;
                $game['away_team']['score'] = $awayScore;
                break;
            }
        }
        
        return $this->saveGames($games);
    }

    /**
     * Add game issue
     */
    public function addIssue(string $gameId, string $issue): bool {
        $games = $this->loadGames();
        
        foreach ($games['games'] as &$game) {
            if ($game['id'] === $gameId) {
                $game['issues'][] = [
                    'timestamp' => date('c'),
                    'description' => $issue
                ];
                break;
            }
        }
        
        return $this->saveGames($games);
    }

    /**
     * Add highlight clip
     */
    public function addHighlight(string $gameId, array $highlightData): bool {
        $games = $this->loadGames();
        
        foreach ($games['games'] as &$game) {
            if ($game['id'] === $gameId) {
                $game['highlights'][] = array_merge($highlightData, [
                    'timestamp' => date('c')
                ]);
                break;
            }
        }
        
        return $this->saveGames($games);
    }

    /**
     * Get system status
     */
    public function getSystemStatus(): array {
        return [
            'streaming_server' => $this->checkStreamingServer(),
            'active_broadcasts' => count($this->getActiveGames()),
            'upcoming_games' => count($this->getUpcomingGames())
        ];
    }

    /**
     * Load games from JSON file
     */
    private function loadGames(): array {
        if (!file_exists($this->gamesFile)) {
            throw new Exception('Games file not found');
        }

        $data = file_get_contents($this->gamesFile);
        return json_decode($data, true);
    }

    /**
     * Save games to JSON file
     */
    private function saveGames(array $games): bool {
        return file_put_contents($this->gamesFile, json_encode($games, JSON_PRETTY_PRINT));
    }

    /**
     * Generate unique stream key
     */
    private function generateStreamKey(): string {
        return bin2hex(random_bytes(16));
    }

    /**
     * Check streaming server status
     */
    private function checkStreamingServer(): bool {
        if (empty($this->antMediaServerUrl)) {
            return false;
        }

        try {
            $ch = curl_init($this->antMediaServerUrl . '/rest/v2/broadcasts/list/0/10');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Authorization: ' . $this->antMediaApiKey
            ]);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            return $httpCode === 200;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Update game analytics
     */
    public function updateAnalytics(string $gameId, array $analyticsData): bool {
        $games = $this->loadGames();
        
        foreach ($games['games'] as &$game) {
            if ($game['id'] === $gameId) {
                $game['analytics'] = array_merge($game['analytics'], $analyticsData);
                break;
            }
        }
        
        return $this->saveGames($games);
    }
} 