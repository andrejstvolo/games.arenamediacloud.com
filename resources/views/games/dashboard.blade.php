@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="bg-white shadow-xl rounded-lg overflow-hidden">
        <!-- Game Header -->
        <div class="bg-gradient-to-r from-blue-600 to-blue-800 p-6">
            <div class="flex justify-between items-center">
                <h1 class="text-2xl font-bold text-white">{{ $game->homeTeam->name }} vs {{ $game->awayTeam->name }}</h1>
                <div class="flex space-x-4">
                    <span class="px-3 py-1 bg-{{ $game->status_color }}-500 text-white rounded-full text-sm">
                        {{ $game->status }}
                    </span>
                    @if($game->is_live)
                        <span class="flex items-center px-3 py-1 bg-red-500 text-white rounded-full text-sm">
                            <span class="animate-ping w-2 h-2 bg-white rounded-full mr-2"></span>
                            LIVE
                        </span>
                    @endif
                </div>
            </div>
            <div class="mt-4 grid grid-cols-3 text-white">
                <div class="text-center">
                    <img src="{{ $game->homeTeam->logo_url }}" alt="{{ $game->homeTeam->name }}" class="w-20 h-20 mx-auto">
                    <p class="mt-2 text-xl font-semibold">{{ $game->homeTeam->name }}</p>
                </div>
                <div class="text-center flex flex-col justify-center">
                    <div class="text-4xl font-bold">
                        {{ $game->home_score }} - {{ $game->away_score }}
                    </div>
                    <div class="mt-2">
                        Period {{ $game->current_period }} | {{ $game->time_remaining }}
                    </div>
                </div>
                <div class="text-center">
                    <img src="{{ $game->awayTeam->logo_url }}" alt="{{ $game->awayTeam->name }}" class="w-20 h-20 mx-auto">
                    <p class="mt-2 text-xl font-semibold">{{ $game->awayTeam->name }}</p>
                </div>
            </div>
        </div>

        <!-- Game Controls -->
        <div class="p-6 border-b">
            <div class="flex justify-center space-x-4">
                @if(!$game->is_live)
                    <button 
                        onclick="startGame()"
                        class="px-4 py-2 bg-green-500 text-white rounded hover:bg-green-600 transition"
                    >
                        Start Game
                    </button>
                @else
                    <button 
                        onclick="updateScore('home', 1)"
                        class="px-4 py-2 bg-blue-500 text-white rounded hover:bg-blue-600 transition"
                    >
                        +1 Home
                    </button>
                    <button 
                        onclick="updateScore('home', 2)"
                        class="px-4 py-2 bg-blue-500 text-white rounded hover:bg-blue-600 transition"
                    >
                        +2 Home
                    </button>
                    <button 
                        onclick="updateScore('home', 3)"
                        class="px-4 py-2 bg-blue-500 text-white rounded hover:bg-blue-600 transition"
                    >
                        +3 Home
                    </button>
                    <button 
                        onclick="updatePeriod()"
                        class="px-4 py-2 bg-yellow-500 text-white rounded hover:bg-yellow-600 transition"
                    >
                        Next Period
                    </button>
                    <button 
                        onclick="updateScore('away', 1)"
                        class="px-4 py-2 bg-red-500 text-white rounded hover:bg-red-600 transition"
                    >
                        +1 Away
                    </button>
                    <button 
                        onclick="updateScore('away', 2)"
                        class="px-4 py-2 bg-red-500 text-white rounded hover:bg-red-600 transition"
                    >
                        +2 Away
                    </button>
                    <button 
                        onclick="updateScore('away', 3)"
                        class="px-4 py-2 bg-red-500 text-white rounded hover:bg-red-600 transition"
                    >
                        +3 Away
                    </button>
                    <button 
                        onclick="endGame()"
                        class="px-4 py-2 bg-gray-500 text-white rounded hover:bg-gray-600 transition"
                    >
                        End Game
                    </button>
                @endif
            </div>
        </div>

        <!-- Stats Tabs -->
        <div class="p-6">
            <div class="border-b border-gray-200">
                <nav class="-mb-px flex space-x-8">
                    <a href="#" class="border-blue-500 text-blue-600 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                        Box Score
                    </a>
                    <a href="#" class="border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                        Play-by-Play
                    </a>
                    <a href="#" class="border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                        Team Stats
                    </a>
                    <a href="#" class="border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                        Player Stats
                    </a>
                </nav>
            </div>

            <!-- Box Score Content -->
            <div class="mt-6">
                <div class="grid grid-cols-2 gap-6">
                    <!-- Home Team -->
                    <div>
                        <h3 class="text-lg font-semibold mb-4">{{ $game->homeTeam->name }}</h3>
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead>
                                <tr>
                                    <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Player</th>
                                    <th class="px-6 py-3 bg-gray-50 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">PTS</th>
                                    <th class="px-6 py-3 bg-gray-50 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">REB</th>
                                    <th class="px-6 py-3 bg-gray-50 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">AST</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($game->homeTeamStats as $stat)
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                        {{ $stat->player_name }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-center">
                                        {{ $stat->points }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-center">
                                        {{ $stat->rebounds }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-center">
                                        {{ $stat->assists }}
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Away Team -->
                    <div>
                        <h3 class="text-lg font-semibold mb-4">{{ $game->awayTeam->name }}</h3>
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead>
                                <tr>
                                    <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Player</th>
                                    <th class="px-6 py-3 bg-gray-50 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">PTS</th>
                                    <th class="px-6 py-3 bg-gray-50 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">REB</th>
                                    <th class="px-6 py-3 bg-gray-50 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">AST</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($game->awayTeamStats as $stat)
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                        {{ $stat->player_name }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-center">
                                        {{ $stat->points }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-center">
                                        {{ $stat->rebounds }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-center">
                                        {{ $stat->assists }}
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    // WebSocket connection
    const gameSocket = new WebSocket(`${window.location.protocol === 'https:' ? 'wss:' : 'ws:'}//${window.location.host}/game/{{ $game->id }}`);

    gameSocket.onmessage = function(event) {
        const data = JSON.parse(event.data);
        updateGameState(data);
    };

    function updateGameState(data) {
        // Update score
        document.getElementById('home-score').textContent = data.home_score;
        document.getElementById('away-score').textContent = data.away_score;
        
        // Update period and time
        document.getElementById('period').textContent = data.current_period;
        document.getElementById('time').textContent = data.time_remaining;
        
        // Update stats
        updateStats(data.home_team_stats, 'home-stats');
        updateStats(data.away_team_stats, 'away-stats');
    }

    function startGame() {
        fetch(`/api/games/{{ $game->id }}/start`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            }
        });
    }

    function endGame() {
        fetch(`/api/games/{{ $game->id }}/end`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            }
        });
    }

    function updateScore(team, points) {
        fetch(`/api/games/{{ $game->id }}/score`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify({ team, points })
        });
    }

    function updatePeriod() {
        fetch(`/api/games/{{ $game->id }}/period`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            }
        });
    }

    function updateStats(stats, tableId) {
        const table = document.getElementById(tableId);
        const tbody = table.querySelector('tbody');
        tbody.innerHTML = '';
        
        stats.forEach(stat => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                    ${stat.player_name}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-center">
                    ${stat.points}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-center">
                    ${stat.rebounds}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-center">
                    ${stat.assists}
                </td>
            `;
            tbody.appendChild(row);
        });
    }
</script>
@endpush
@endsection 