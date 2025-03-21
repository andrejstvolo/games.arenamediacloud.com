<?php

namespace App\Services;

use Exception;
use OpenAI;

class AIService {
    private $client;
    private $broadcastService;
    private $overlayService;

    public function __construct() {
        $this->client = OpenAI::client($_ENV['OPENAI_API_KEY']);
        $this->broadcastService = new BroadcastService();
        $this->overlayService = new OverlayService();
    }

    /**
     * Process natural language command
     */
    public function processCommand(string $command): array {
        try {
            $response = $this->client->chat()->create([
                'model' => 'gpt-4',
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => $this->getSystemPrompt()
                    ],
                    [
                        'role' => 'user',
                        'content' => $command
                    ]
                ]
            ]);

            $action = $this->parseResponse($response->choices[0]->message->content);
            return $this->executeAction($action);
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error processing command: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get system prompt for AI
     */
    private function getSystemPrompt(): string {
        return "You are an AI assistant for a sports broadcast platform. You can help with:
                1. Creating and managing games
                2. Checking stream status
                3. Generating reports
                4. Managing overlays
                5. Troubleshooting issues

                Please analyze the user's command and return a structured action in JSON format.
                Example actions:
                {
                    'action': 'create_game',
                    'params': {
                        'league': 'RKL',
                        'home_team': 'Eagles',
                        'away_team': 'Hawks',
                        'start_time': '2024-03-20T19:00:00Z'
                    }
                }";
    }

    /**
     * Parse AI response into action
     */
    private function parseResponse(string $response): array {
        return json_decode($response, true);
    }

    /**
     * Execute parsed action
     */
    private function executeAction(array $action): array {
        switch ($action['action']) {
            case 'create_game':
                return $this->createGame($action['params']);
            
            case 'check_stream':
                return $this->checkStreamStatus();
            
            case 'generate_report':
                return $this->generateReport($action['params']);
            
            case 'manage_overlay':
                return $this->manageOverlay($action['params']);
            
            case 'troubleshoot':
                return $this->troubleshoot($action['params']);
            
            default:
                throw new Exception('Unknown action');
        }
    }

    /**
     * Create a new game
     */
    private function createGame(array $params): array {
        try {
            $gameData = [
                'league' => $params['league'],
                'league_name' => $params['league'],
                'home_team' => [
                    'name' => $params['home_team'],
                    'score' => 0
                ],
                'away_team' => [
                    'name' => $params['away_team'],
                    'score' => 0
                ],
                'start_time' => $params['start_time']
            ];

            if ($this->broadcastService->createGame($gameData)) {
                return [
                    'success' => true,
                    'message' => 'Game created successfully'
                ];
            }

            throw new Exception('Failed to create game');
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Check stream status
     */
    private function checkStreamStatus(): array {
        try {
            $status = $this->broadcastService->getSystemStatus();
            $activeGames = $this->broadcastService->getActiveGames();

            return [
                'success' => true,
                'data' => [
                    'streaming_server' => $status['streaming_server'] ? 'Online' : 'Offline',
                    'active_broadcasts' => count($activeGames),
                    'games' => array_map(function($game) {
                        return [
                            'id' => $game['id'],
                            'league' => $game['league_name'],
                            'teams' => $game['home_team']['name'] . ' vs ' . $game['away_team']['name'],
                            'score' => $game['home_team']['score'] . ' - ' . $game['away_team']['score']
                        ];
                    }, $activeGames)
                ]
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Generate analytics report
     */
    private function generateReport(array $params): array {
        try {
            // Implementation depends on specific reporting requirements
            return [
                'success' => true,
                'message' => 'Report generation started',
                'report_id' => uniqid('report_')
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Manage overlay settings
     */
    private function manageOverlay(array $params): array {
        try {
            if ($this->overlayService->updateGameOverlays($params['game_id'], $params['settings'])) {
                return [
                    'success' => true,
                    'message' => 'Overlay settings updated'
                ];
            }

            throw new Exception('Failed to update overlay settings');
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Troubleshoot issues
     */
    private function troubleshoot(array $params): array {
        try {
            // Implement troubleshooting logic based on common issues
            $suggestions = [
                'Check stream key configuration',
                'Verify network connectivity',
                'Check encoder settings',
                'Verify server status'
            ];

            return [
                'success' => true,
                'suggestions' => $suggestions
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Get proactive suggestions
     */
    public function getProactiveSuggestions(): array {
        try {
            $status = $this->broadcastService->getSystemStatus();
            $suggestions = [];

            if (!$status['streaming_server']) {
                $suggestions[] = 'Streaming server appears to be offline. Check server status and configuration.';
            }

            if ($status['active_broadcasts'] === 0) {
                $suggestions[] = 'No active broadcasts. Check upcoming games schedule.';
            }

            return [
                'success' => true,
                'suggestions' => $suggestions
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
} 