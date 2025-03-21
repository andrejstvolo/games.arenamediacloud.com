<?php

namespace App\Services;

use Exception;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class FibaApiService
{
    private $client;
    private $apiKey;
    private $apiUrl;
    private $liveUrl;

    public function __construct()
    {
        $this->apiKey = config('services.fiba.api_key');
        $this->apiUrl = config('services.fiba.api_url');
        $this->liveUrl = config('services.fiba.live_url');
        
        $this->client = new Client([
            'headers' => [
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Accept' => 'application/json',
            ]
        ]);
    }

    /**
     * Get all available leagues
     */
    public function getLeagues(array $filters = []): array
    {
        $cacheKey = 'fiba_leagues_' . md5(json_encode($filters));
        
        return Cache::remember($cacheKey, 3600, function () use ($filters) {
            try {
                $response = $this->client->get($this->apiUrl . '/leagues', [
                    'query' => $filters
                ]);
                
                return json_decode($response->getBody()->getContents(), true);
            } catch (Exception $e) {
                Log::error('FIBA API Error: ' . $e->getMessage());
                throw new Exception('Failed to fetch leagues from FIBA API');
            }
        });
    }

    /**
     * Get league details
     */
    public function getLeague(string $leagueId): array
    {
        $cacheKey = 'fiba_league_' . $leagueId;
        
        return Cache::remember($cacheKey, 3600, function () use ($leagueId) {
            try {
                $response = $this->client->get($this->apiUrl . '/leagues/' . $leagueId);
                return json_decode($response->getBody()->getContents(), true);
            } catch (Exception $e) {
                Log::error('FIBA API Error: ' . $e->getMessage());
                throw new Exception('Failed to fetch league details from FIBA API');
            }
        });
    }

    /**
     * Get teams in a league
     */
    public function getLeagueTeams(string $leagueId): array
    {
        $cacheKey = 'fiba_league_teams_' . $leagueId;
        
        return Cache::remember($cacheKey, 3600, function () use ($leagueId) {
            try {
                $response = $this->client->get($this->apiUrl . '/leagues/' . $leagueId . '/teams');
                return json_decode($response->getBody()->getContents(), true);
            } catch (Exception $e) {
                Log::error('FIBA API Error: ' . $e->getMessage());
                throw new Exception('Failed to fetch league teams from FIBA API');
            }
        });
    }

    /**
     * Get upcoming games for a league
     */
    public function getUpcomingGames(string $leagueId): array
    {
        try {
            $response = $this->client->get($this->apiUrl . '/leagues/' . $leagueId . '/schedule', [
                'query' => [
                    'from' => date('Y-m-d'),
                    'to' => date('Y-m-d', strtotime('+7 days'))
                ]
            ]);
            
            return json_decode($response->getBody()->getContents(), true);
        } catch (Exception $e) {
            Log::error('FIBA API Error: ' . $e->getMessage());
            throw new Exception('Failed to fetch upcoming games from FIBA API');
        }
    }

    /**
     * Get live game data
     */
    public function getLiveGameData(string $gameId): array
    {
        try {
            $response = $this->client->get($this->liveUrl . '/games/' . $gameId);
            return json_decode($response->getBody()->getContents(), true);
        } catch (Exception $e) {
            Log::error('FIBA API Error: ' . $e->getMessage());
            throw new Exception('Failed to fetch live game data from FIBA API');
        }
    }

    /**
     * Get game statistics
     */
    public function getGameStats(string $gameId): array
    {
        $cacheKey = 'fiba_game_stats_' . $gameId;
        $cacheDuration = 60; // Cache for 1 minute for live games
        
        return Cache::remember($cacheKey, $cacheDuration, function () use ($gameId) {
            try {
                $response = $this->client->get($this->apiUrl . '/games/' . $gameId . '/statistics');
                return json_decode($response->getBody()->getContents(), true);
            } catch (Exception $e) {
                Log::error('FIBA API Error: ' . $e->getMessage());
                throw new Exception('Failed to fetch game statistics from FIBA API');
            }
        });
    }

    /**
     * Get team statistics
     */
    public function getTeamStats(string $teamId, array $filters = []): array
    {
        $cacheKey = 'fiba_team_stats_' . $teamId . '_' . md5(json_encode($filters));
        
        return Cache::remember($cacheKey, 3600, function () use ($teamId, $filters) {
            try {
                $response = $this->client->get($this->apiUrl . '/teams/' . $teamId . '/statistics', [
                    'query' => $filters
                ]);
                
                return json_decode($response->getBody()->getContents(), true);
            } catch (Exception $e) {
                Log::error('FIBA API Error: ' . $e->getMessage());
                throw new Exception('Failed to fetch team statistics from FIBA API');
            }
        });
    }

    /**
     * Get player statistics
     */
    public function getPlayerStats(string $playerId, array $filters = []): array
    {
        $cacheKey = 'fiba_player_stats_' . $playerId . '_' . md5(json_encode($filters));
        
        return Cache::remember($cacheKey, 3600, function () use ($playerId, $filters) {
            try {
                $response = $this->client->get($this->apiUrl . '/players/' . $playerId . '/statistics', [
                    'query' => $filters
                ]);
                
                return json_decode($response->getBody()->getContents(), true);
            } catch (Exception $e) {
                Log::error('FIBA API Error: ' . $e->getMessage());
                throw new Exception('Failed to fetch player statistics from FIBA API');
            }
        });
    }

    /**
     * Sync league data from FIBA API
     */
    public function syncLeagueData(string $leagueId): bool
    {
        try {
            $leagueData = $this->getLeague($leagueId);
            $teamsData = $this->getLeagueTeams($leagueId);
            
            // Update league information
            $league = League::updateOrCreate(
                ['external_id' => $leagueId],
                [
                    'name' => $leagueData['name'],
                    'sport_type' => 'basketball',
                    'country' => $leagueData['country'] ?? null,
                    'settings' => json_encode($leagueData['settings'] ?? [])
                ]
            );
            
            // Update teams information
            foreach ($teamsData as $teamData) {
                Team::updateOrCreate(
                    ['external_id' => $teamData['id']],
                    [
                        'league_id' => $league->id,
                        'name' => $teamData['name'],
                        'city' => $teamData['city'] ?? null,
                        'venue' => $teamData['venue'] ?? null,
                        'settings' => json_encode($teamData['settings'] ?? [])
                    ]
                );
            }
            
            return true;
        } catch (Exception $e) {
            Log::error('FIBA Sync Error: ' . $e->getMessage());
            return false;
        }
    }
} 