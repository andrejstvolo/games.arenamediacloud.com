@extends('layouts.app')

@section('title', $league->name . ' Schedule')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="md:flex md:items-center md:justify-between">
            <div class="flex-1 min-w-0">
                <h2 class="text-2xl font-bold leading-7 text-gray-900 sm:text-3xl sm:truncate">
                    Schedule
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    Manage game schedule for {{ $league->name }}
                </p>
            </div>
            <div class="mt-4 flex md:mt-0 md:ml-4">
                <a href="{{ route('leagues.dashboard', $league) }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                    Back to Dashboard
                </a>
                <button type="button" onclick="window.location.href='{{ route('games.create', ['league' => $league->id]) }}'" class="ml-3 inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                    Schedule Game
                </button>
            </div>
        </div>

        <!-- Filters -->
        <div class="mt-6">
            <div class="flex flex-col sm:flex-row sm:space-x-4">
                <div class="flex-1">
                    <label for="date-range" class="block text-sm font-medium text-gray-700">Date Range</label>
                    <select id="date-range" name="date-range" class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-md">
                        <option value="upcoming">Upcoming Games</option>
                        <option value="past">Past Games</option>
                        <option value="all">All Games</option>
                        <option value="custom">Custom Range</option>
                    </select>
                </div>
                <div class="flex-1 mt-4 sm:mt-0">
                    <label for="team-filter" class="block text-sm font-medium text-gray-700">Filter by Team</label>
                    <select id="team-filter" name="team-filter" class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-md">
                        <option value="">All Teams</option>
                        @foreach($teams as $team)
                            <option value="{{ $team->id }}">{{ $team->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex-1 mt-4 sm:mt-0">
                    <label for="venue-filter" class="block text-sm font-medium text-gray-700">Filter by Venue</label>
                    <select id="venue-filter" name="venue-filter" class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-md">
                        <option value="">All Venues</option>
                        @foreach($venues as $venue)
                            <option value="{{ $venue }}">{{ $venue }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            
            <!-- Custom Date Range (initially hidden) -->
            <div id="custom-date-range" class="hidden mt-4 flex space-x-4">
                <div class="flex-1">
                    <label for="start-date" class="block text-sm font-medium text-gray-700">Start Date</label>
                    <input type="date" id="start-date" name="start-date" class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-md">
                </div>
                <div class="flex-1">
                    <label for="end-date" class="block text-sm font-medium text-gray-700">End Date</label>
                    <input type="date" id="end-date" name="end-date" class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-md">
                </div>
            </div>
        </div>

        <!-- Schedule Timeline -->
        <div class="mt-8 flow-root">
            <ul role="list" class="-mb-8">
                @foreach($games as $date => $dateGames)
                    <li>
                        <div class="relative pb-8">
                            <span class="absolute top-4 left-4 -ml-px h-full w-0.5 bg-gray-200" aria-hidden="true"></span>
                            <div class="relative flex space-x-3">
                                <div>
                                    <span class="h-8 w-8 rounded-full bg-gray-400 flex items-center justify-center ring-8 ring-white">
                                        <svg class="h-5 w-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                        </svg>
                                    </span>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="text-sm font-medium text-gray-900">{{ $date }}</div>
                                    <div class="mt-2 space-y-4">
                                        @foreach($dateGames as $game)
                                            <div class="bg-white shadow overflow-hidden sm:rounded-lg">
                                                <div class="px-4 py-5 sm:p-6">
                                                    <div class="flex items-center justify-between">
                                                        <div class="flex items-center space-x-8">
                                                            <div class="flex items-center">
                                                                @if($game->homeTeam->logo_url)
                                                                    <img class="h-10 w-10" src="{{ $game->homeTeam->logo_url }}" alt="{{ $game->homeTeam->name }}">
                                                                @endif
                                                                <div class="ml-3">
                                                                    <p class="text-sm font-medium text-gray-900">{{ $game->homeTeam->name }}</p>
                                                                    <p class="text-sm text-gray-500">Home</p>
                                                                </div>
                                                            </div>
                                                            <div class="text-center">
                                                                <span class="text-lg font-medium text-gray-900">vs</span>
                                                            </div>
                                                            <div class="flex items-center">
                                                                @if($game->awayTeam->logo_url)
                                                                    <img class="h-10 w-10" src="{{ $game->awayTeam->logo_url }}" alt="{{ $game->awayTeam->name }}">
                                                                @endif
                                                                <div class="ml-3">
                                                                    <p class="text-sm font-medium text-gray-900">{{ $game->awayTeam->name }}</p>
                                                                    <p class="text-sm text-gray-500">Away</p>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="text-right">
                                                            <p class="text-sm font-medium text-gray-900">{{ $game->start_time->format('H:i') }}</p>
                                                            <p class="text-sm text-gray-500">{{ $game->venue }}</p>
                                                        </div>
                                                    </div>
                                                    <div class="mt-4 flex justify-between items-center">
                                                        <div class="flex items-center space-x-2">
                                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $game->status === 'scheduled' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' }}">
                                                                {{ ucfirst($game->status) }}
                                                            </span>
                                                            @if($game->broadcast_url)
                                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                                    Broadcast Available
                                                                </span>
                                                            @endif
                                                        </div>
                                                        <div class="flex space-x-3">
                                                            <a href="{{ route('games.show', $game) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-900">
                                                                View Details
                                                            </a>
                                                            @if($game->status === 'scheduled')
                                                                <a href="{{ route('games.edit', $game) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-900">
                                                                    Edit
                                                                </a>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>

        <!-- Pagination -->
        <div class="mt-6">
            {{ $games->links() }}
        </div>
    </div>
</div>

@push('scripts')
<script>
    // Date range filter functionality
    const dateRangeSelect = document.getElementById('date-range');
    const customDateRange = document.getElementById('custom-date-range');
    const startDateInput = document.getElementById('start-date');
    const endDateInput = document.getElementById('end-date');

    dateRangeSelect.addEventListener('change', function(e) {
        if (e.target.value === 'custom') {
            customDateRange.classList.remove('hidden');
        } else {
            customDateRange.classList.add('hidden');
            // Submit form with selected range
            applyFilters();
        }
    });

    // Apply all filters
    function applyFilters() {
        const params = new URLSearchParams();
        
        // Date range
        const dateRange = dateRangeSelect.value;
        if (dateRange === 'custom') {
            params.append('start_date', startDateInput.value);
            params.append('end_date', endDateInput.value);
        } else {
            params.append('date_range', dateRange);
        }
        
        // Team filter
        const teamId = document.getElementById('team-filter').value;
        if (teamId) {
            params.append('team_id', teamId);
        }
        
        // Venue filter
        const venue = document.getElementById('venue-filter').value;
        if (venue) {
            params.append('venue', venue);
        }
        
        // Redirect with filters
        window.location.href = `${window.location.pathname}?${params.toString()}`;
    }

    // Add event listeners for filter changes
    document.getElementById('team-filter').addEventListener('change', applyFilters);
    document.getElementById('venue-filter').addEventListener('change', applyFilters);
    startDateInput.addEventListener('change', applyFilters);
    endDateInput.addEventListener('change', applyFilters);

    // Initialize date inputs with current filters if any
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('start_date')) {
        startDateInput.value = urlParams.get('start_date');
        endDateInput.value = urlParams.get('end_date');
        dateRangeSelect.value = 'custom';
        customDateRange.classList.remove('hidden');
    }
</script>
@endpush
@endsection 