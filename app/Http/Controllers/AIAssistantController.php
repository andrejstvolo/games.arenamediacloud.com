<?php

namespace App\Http\Controllers;

use App\Services\AIAssistantService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Exception;

class AIAssistantController extends Controller
{
    protected $aiAssistantService;

    public function __construct(AIAssistantService $aiAssistantService)
    {
        $this->aiAssistantService = $aiAssistantService;
    }

    /**
     * Process a natural language command
     */
    public function processCommand(Request $request)
    {
        try {
            $request->validate([
                'command' => 'required|string'
            ]);

            $result = $this->aiAssistantService->processCommand(
                $request->input('command'),
                $request->user()
            );

            return response()->json($result);
        } catch (Exception $e) {
            Log::error('Failed to process AI command: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to process command',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get available commands and examples
     */
    public function getCommands(Request $request)
    {
        return response()->json([
            'success' => true,
            'data' => [
                'commands' => [
                    [
                        'name' => 'create_game',
                        'description' => 'Create a new game',
                        'examples' => [
                            "Create tomorrow's basketball game in RKL league at 19:00",
                            "Schedule a football match between Team A and Team B for next Saturday"
                        ]
                    ],
                    [
                        'name' => 'check_stream',
                        'description' => 'Check stream status',
                        'examples' => [
                            "Show stream status of live games",
                            "Check if the RKL game is streaming properly"
                        ]
                    ],
                    [
                        'name' => 'generate_report',
                        'description' => 'Generate reports',
                        'examples' => [
                            "Generate weekly report for RKL league",
                            "Show monthly analytics for all games"
                        ]
                    ],
                    [
                        'name' => 'manage_highlight',
                        'description' => 'Manage game highlights',
                        'examples' => [
                            "Create highlight from the last 5 minutes",
                            "Export highlights to social media"
                        ]
                    ],
                    [
                        'name' => 'check_health',
                        'description' => 'Check system health',
                        'examples' => [
                            "Show system health status",
                            "Check if all services are running"
                        ]
                    ]
                ]
            ]
        ]);
    }
} 