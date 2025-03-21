<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Controllers\DashboardController;
use App\Controllers\AuthController;
use App\Services\BroadcastService;
use App\Services\OverlayService;
use App\Services\AIService;

// Initialize services
$auth = new AuthController();
$broadcast = new BroadcastService();
$overlay = new OverlayService();
$ai = new AIService();

// Check authentication
if (!$auth->isAuthenticated()) {
    header('Location: /auth/login.php');
    exit();
}

// Get user data
$user = $auth->getCurrentUser();

// Get active games
$activeGames = $broadcast->getActiveGames();

// Get upcoming games
$upcomingGames = $broadcast->getUpcomingGames();

// Get system status
$systemStatus = $broadcast->getSystemStatus();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sports Broadcast Platform - Master Control</title>
    <link href="/dist/output.css" rel="stylesheet">
    <script src="/dist/app.js" defer></script>
</head>
<body class="bg-gray-100">
    <div id="app">
        <!-- Navigation -->
        <nav class="bg-white shadow-lg">
            <div class="max-w-7xl mx-auto px-4">
                <div class="flex justify-between h-16">
                    <div class="flex">
                        <div class="flex-shrink-0 flex items-center">
                            <img class="h-8 w-auto" src="/assets/logos/platform-logo.png" alt="Platform Logo">
                        </div>
                        <div class="hidden md:ml-6 md:flex md:space-x-8">
                            <a href="#" class="border-indigo-500 text-gray-900 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
                                Dashboard
                            </a>
                            <a href="/leagues" class="border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
                                Leagues
                            </a>
                            <a href="/reporting" class="border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
                                Analytics
                            </a>
                        </div>
                    </div>
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <button type="button" class="relative inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-indigo-600 shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                <span>New Broadcast</span>
                            </button>
                        </div>
                        <div class="hidden md:ml-4 md:flex-shrink-0 md:flex md:items-center">
                            <!-- Profile dropdown -->
                            <div class="ml-3 relative">
                                <div>
                                    <button type="button" class="bg-white rounded-full flex text-sm focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" id="user-menu-button" aria-expanded="false" aria-haspopup="true">
                                        <span class="sr-only">Open user menu</span>
                                        <img class="h-8 w-8 rounded-full" src="https://ui-avatars.com/api/?name=<?= urlencode($user['name']) ?>" alt="">
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Main Content -->
        <div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
            <!-- System Status -->
            <div class="bg-white overflow-hidden shadow rounded-lg divide-y divide-gray-200 mb-6">
                <div class="px-4 py-5 sm:px-6">
                    <h3 class="text-lg leading-6 font-medium text-gray-900">System Status</h3>
                </div>
                <div class="px-4 py-5 sm:p-6">
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                        <div class="bg-green-100 rounded-md p-4">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="h-3 w-3 rounded-full bg-green-500"></div>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-green-800">Streaming Server</h3>
                                    <p class="mt-1 text-sm text-green-600">Operational</p>
                                </div>
                            </div>
                        </div>
                        <!-- Add more status indicators -->
                    </div>
                </div>
            </div>

            <!-- Active Broadcasts -->
            <div class="bg-white overflow-hidden shadow rounded-lg divide-y divide-gray-200 mb-6">
                <div class="px-4 py-5 sm:px-6">
                    <h3 class="text-lg leading-6 font-medium text-gray-900">Active Broadcasts</h3>
                </div>
                <div class="px-4 py-5 sm:p-6">
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        <?php foreach ($activeGames as $game): ?>
                        <div class="bg-white overflow-hidden shadow rounded-lg border">
                            <div class="px-4 py-5 sm:p-6">
                                <div class="flex items-center justify-between">
                                    <div class="flex-1">
                                        <h4 class="text-lg font-semibold"><?= htmlspecialchars($game['league_name']) ?></h4>
                                        <p class="mt-1 text-sm text-gray-500">
                                            <?= htmlspecialchars($game['home_team']['name']) ?> vs <?= htmlspecialchars($game['away_team']['name']) ?>
                                        </p>
                                    </div>
                                    <div class="ml-4">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                            Live
                                        </span>
                                    </div>
                                </div>
                                <div class="mt-4">
                                    <div class="text-2xl font-bold text-center">
                                        <?= $game['home_team']['score'] ?> - <?= $game['away_team']['score'] ?>
                                    </div>
                                </div>
                                <div class="mt-4 flex justify-center space-x-2">
                                    <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                        Control Room
                                    </button>
                                    <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-indigo-700 bg-indigo-100 hover:bg-indigo-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                        Analytics
                                    </button>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Upcoming Games -->
            <div class="bg-white overflow-hidden shadow rounded-lg divide-y divide-gray-200">
                <div class="px-4 py-5 sm:px-6">
                    <h3 class="text-lg leading-6 font-medium text-gray-900">Upcoming Games</h3>
                </div>
                <div class="px-4 py-5 sm:p-6">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        League
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Teams
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Date & Time
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Status
                                    </th>
                                    <th scope="col" class="relative px-6 py-3">
                                        <span class="sr-only">Actions</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($upcomingGames as $game): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                        <?= htmlspecialchars($game['league_name']) ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?= htmlspecialchars($game['home_team']['name']) ?> vs <?= htmlspecialchars($game['away_team']['name']) ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?= date('M j, Y H:i', strtotime($game['start_time'])) ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                            Scheduled
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <a href="#" class="text-indigo-600 hover:text-indigo-900">Setup</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- AI Assistant Modal -->
    <div id="ai-assistant" class="fixed bottom-4 right-4">
        <button type="button" class="bg-indigo-600 p-3 rounded-full text-white shadow-lg hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
            </svg>
        </button>
    </div>

    <script>
        // Initialize WebSocket connection
        const socket = io('<?= $_ENV['PUSHER_HOST'] ?>:<?= $_ENV['PUSHER_PORT'] ?>', {
            path: '/socket.io',
            transports: ['websocket']
        });

        // Listen for real-time updates
        socket.on('game_update', (data) => {
            // Update game data in real-time
            updateGameData(data);
        });

        // AI Assistant Integration
        const aiAssistant = document.getElementById('ai-assistant');
        aiAssistant.addEventListener('click', () => {
            // Open AI Assistant chat interface
            openAIChat();
        });

        // Helper functions
        function updateGameData(data) {
            // Update DOM with new game data
            console.log('Updating game data:', data);
        }

        function openAIChat() {
            // Initialize AI chat interface
            console.log('Opening AI chat interface');
        }
    </script>
</body>
</html> 