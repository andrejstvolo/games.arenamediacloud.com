<?php

namespace App\Services;

use App\Models\Game;
use App\Models\League;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Exception;

class AIAssistantService
{
    protected $apiUrl;
    protected $apiKey;
    protected $model;
    protected $maxTokens;
    protected $temperature;

    public function __construct()
    {
        $this->apiUrl = config('ai_assistant.api_url');
        $this->apiKey = config('ai_assistant.api_key');
        $this->model = config('ai_assistant.model', 'gpt-4');
        $this->maxTokens = config('ai_assistant.max_tokens', 1000);
        $this->temperature = config('ai_assistant.temperature', 0.7);
    }

    /**
     * Process a natural language command
     */
    public function processCommand(string $command, User $user)
    {
        try {
            // Prepare context for the AI
            $context = $this->prepareContext($user);

            // Send command to AI service
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiKey}"
            ])->post("{$this->apiUrl}/api/chat", [
                'model' => $this->model,
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => $this->getSystemPrompt()
                    ],
                    [
                        'role' => 'user',
                        'content' => $command
                    ]
                ],
                'context' => $context,
                'max_tokens' => $this->maxTokens,
                'temperature' => $this->temperature
            ]);

            if (!$response->successful()) {
                throw new Exception("Failed to process command: " . $response->body());
            }

            $result = $response->json();
            
            // Execute the command if it's valid
            if ($result['is_valid_command']) {
                return $this->executeCommand($result['command'], $user);
            }

            return [
                'success' => false,
                'message' => $result['error_message'] ?? 'Invalid command'
            ];
        } catch (Exception $e) {
            Log::error('Failed to process AI command: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to process command'
            ];
        }
    }

    /**
     * Prepare context for the AI
     */
    protected function prepareContext(User $user): array
    {
        return [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'roles' => $user->roles->pluck('name'),
                'organization_id' => $user->organization_id
            ],
            'active_games' => Game::where('status', 'live')
                ->whereHas('league', function ($query) use ($user) {
                    $query->where('organization_id', $user->organization_id);
                })
                ->get()
                ->map(function ($game) {
                    return [
                        'id' => $game->id,
                        'title' => $game->title,
                        'league' => $game->league->name,
                        'status' => $game->status
                    ];
                }),
            'leagues' => League::where('organization_id', $user->organization_id)
                ->get()
                ->map(function ($league) {
                    return [
                        'id' => $league->id,
                        'name' => $league->name,
                        'sport' => $league->sport
                    ];
                })
        ];
    }

    /**
     * Get system prompt for the AI
     */
    protected function getSystemPrompt(): string
    {
        return "You are an AI assistant for a sports broadcasting platform. Your role is to help users manage games, leagues, and broadcasts through natural language commands. You can:

1. Create and manage games
2. Check stream status
3. Generate reports
4. Manage highlights
5. Monitor system health
6. Answer questions about the platform

Always validate user permissions before executing commands. If a command is invalid or the user lacks permission, provide a clear explanation.";
    }

    /**
     * Execute the validated command
     */
    protected function executeCommand(array $command, User $user)
    {
        try {
            switch ($command['action']) {
                case 'create_game':
                    return $this->createGame($command['params'], $user);
                case 'check_stream':
                    return $this->checkStreamStatus($command['params'], $user);
                case 'generate_report':
                    return $this->generateReport($command['params'], $user);
                case 'manage_highlight':
                    return $this->manageHighlight($command['params'], $user);
                case 'check_health':
                    return $this->checkSystemHealth($user);
                default:
                    throw new Exception('Unknown command action');
            }
        } catch (Exception $e) {
            Log::error('Failed to execute AI command: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to execute command'
            ];
        }
    }

    /**
     * Create a new game
     */
    protected function createGame(array $params, User $user)
    {
        // Implementation will be added later
        return [
            'success' => true,
            'message' => 'Game creation command received'
        ];
    }

    /**
     * Check stream status
     */
    protected function checkStreamStatus(array $params, User $user)
    {
        // Implementation will be added later
        return [
            'success' => true,
            'message' => 'Stream status check command received'
        ];
    }

    /**
     * Generate a report
     */
    protected function generateReport(array $params, User $user)
    {
        // Implementation will be added later
        return [
            'success' => true,
            'message' => 'Report generation command received'
        ];
    }

    /**
     * Manage highlights
     */
    protected function manageHighlight(array $params, User $user)
    {
        // Implementation will be added later
        return [
            'success' => true,
            'message' => 'Highlight management command received'
        ];
    }

    /**
     * Check system health
     */
    protected function checkSystemHealth(User $user)
    {
        // Implementation will be added later
        return [
            'success' => true,
            'message' => 'System health check command received'
        ];
    }
} 