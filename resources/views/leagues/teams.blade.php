@extends('layouts.app')

@section('title', $league->name . ' Teams')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="md:flex md:items-center md:justify-between">
            <div class="flex-1 min-w-0">
                <h2 class="text-2xl font-bold leading-7 text-gray-900 sm:text-3xl sm:truncate">
                    Teams
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    Manage teams in {{ $league->name }}
                </p>
            </div>
            <div class="mt-4 flex md:mt-0 md:ml-4">
                <a href="{{ route('leagues.dashboard', $league) }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                    Back to Dashboard
                </a>
                <button type="button" onclick="window.location.href='{{ route('teams.create', ['league' => $league->id]) }}'" class="ml-3 inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                    Add Team
                </button>
            </div>
        </div>

        <!-- Search and Filters -->
        <div class="mt-6">
            <div class="flex space-x-4">
                <div class="flex-1">
                    <label for="search" class="sr-only">Search teams</label>
                    <div class="relative rounded-md shadow-sm">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </div>
                        <input type="text" name="search" id="search" class="focus:ring-indigo-500 focus:border-indigo-500 block w-full pl-10 sm:text-sm border-gray-300 rounded-md" placeholder="Search teams...">
                    </div>
                </div>
                <div class="flex-shrink-0">
                    <select id="sort" name="sort" class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-md">
                        <option value="name">Sort by Name</option>
                        <option value="wins">Sort by Wins</option>
                        <option value="created">Sort by Date Added</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Teams Grid -->
        <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($teams as $team)
                <div class="bg-white overflow-hidden shadow rounded-lg divide-y divide-gray-200">
                    <div class="px-4 py-5 sm:px-6">
                        <div class="flex items-center">
                            @if($team->logo_url)
                                <img class="h-12 w-12 rounded-full" src="{{ $team->logo_url }}" alt="{{ $team->name }}">
                            @else
                                <div class="h-12 w-12 rounded-full bg-gray-200 flex items-center justify-center">
                                    <span class="text-gray-500 text-lg font-medium">{{ substr($team->name, 0, 2) }}</span>
                                </div>
                            @endif
                            <div class="ml-4">
                                <h3 class="text-lg font-medium leading-6 text-gray-900">
                                    {{ $team->name }}
                                </h3>
                                <p class="text-sm text-gray-500">
                                    {{ $team->city }}, {{ $team->country }}
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="px-4 py-4 sm:px-6">
                        <dl class="grid grid-cols-2 gap-x-4 gap-y-4">
                            <div class="sm:col-span-1">
                                <dt class="text-sm font-medium text-gray-500">
                                    Record
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ $team->wins }}-{{ $team->losses }}
                                </dd>
                            </div>
                            <div class="sm:col-span-1">
                                <dt class="text-sm font-medium text-gray-500">
                                    Win %
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ $team->wins + $team->losses > 0 ? number_format($team->wins / ($team->wins + $team->losses) * 100, 1) : '0.0' }}%
                                </dd>
                            </div>
                            <div class="sm:col-span-1">
                                <dt class="text-sm font-medium text-gray-500">
                                    Points For
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ number_format($team->points_for / ($team->wins + $team->losses), 1) }}
                                </dd>
                            </div>
                            <div class="sm:col-span-1">
                                <dt class="text-sm font-medium text-gray-500">
                                    Points Against
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ number_format($team->points_against / ($team->wins + $team->losses), 1) }}
                                </dd>
                            </div>
                        </dl>
                    </div>
                    <div class="px-4 py-4 sm:px-6 bg-gray-50">
                        <div class="flex justify-between">
                            <a href="{{ route('teams.show', $team) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-900">
                                View Details
                            </a>
                            <a href="{{ route('teams.edit', $team) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-900">
                                Edit Team
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Pagination -->
        <div class="mt-6">
            {{ $teams->links() }}
        </div>
    </div>
</div>

@push('scripts')
<script>
    // Search functionality
    const searchInput = document.getElementById('search');
    const teamsGrid = document.querySelector('.grid');
    let searchTimeout;

    searchInput.addEventListener('input', function(e) {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            const searchTerm = e.target.value.toLowerCase();
            const teams = teamsGrid.children;

            Array.from(teams).forEach(team => {
                const teamName = team.querySelector('h3').textContent.toLowerCase();
                const teamLocation = team.querySelector('p').textContent.toLowerCase();
                
                if (teamName.includes(searchTerm) || teamLocation.includes(searchTerm)) {
                    team.style.display = '';
                } else {
                    team.style.display = 'none';
                }
            });
        }, 300);
    });

    // Sorting functionality
    const sortSelect = document.getElementById('sort');
    
    sortSelect.addEventListener('change', function(e) {
        const sortBy = e.target.value;
        const teams = Array.from(teamsGrid.children);

        teams.sort((a, b) => {
            if (sortBy === 'name') {
                const nameA = a.querySelector('h3').textContent;
                const nameB = b.querySelector('h3').textContent;
                return nameA.localeCompare(nameB);
            } else if (sortBy === 'wins') {
                const winsA = parseInt(a.querySelector('dd').textContent);
                const winsB = parseInt(b.querySelector('dd').textContent);
                return winsB - winsA;
            } else if (sortBy === 'created') {
                // Assuming there's a data attribute for creation date
                const dateA = new Date(a.dataset.created);
                const dateB = new Date(b.dataset.created);
                return dateB - dateA;
            }
        });

        teams.forEach(team => teamsGrid.appendChild(team));
    });
</script>
@endpush
@endsection 