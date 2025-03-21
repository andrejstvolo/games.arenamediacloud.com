@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="bg-white shadow-xl rounded-lg overflow-hidden">
        <!-- Header -->
        <div class="bg-gradient-to-r from-blue-600 to-blue-800 p-6">
            <div class="flex justify-between items-center">
                <h1 class="text-2xl font-bold text-white">Game Events</h1>
                <div class="flex space-x-4">
                    <button 
                        onclick="window.location.href='{{ route('games.show', $game->id) }}'"
                        class="px-4 py-2 bg-white text-blue-600 rounded hover:bg-blue-50 transition"
                    >
                        Back to Game
                    </button>
                    @if($game->is_live)
                    <button 
                        onclick="createEvent()"
                        class="px-4 py-2 bg-green-500 text-white rounded hover:bg-green-600 transition"
                    >
                        New Event
                    </button>
                    @endif
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="p-6 border-b">
            <div class="grid grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Event Type</label>
                    <select id="event-type" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">All Types</option>
                        <option value="score">Score</option>
                        <option value="foul">Foul</option>
                        <option value="timeout">Timeout</option>
                        <option value="substitution">Substitution</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Team</label>
                    <select id="team" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">Both Teams</option>
                        <option value="{{ $game->home_team_id }}">{{ $game->homeTeam->name }}</option>
                        <option value="{{ $game->away_team_id }}">{{ $game->awayTeam->name }}</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Period</label>
                    <select id="period" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">All Periods</option>
                        @for($i = 1; $i <= $game->current_period; $i++)
                        <option value="{{ $i }}">Period {{ $i }}</option>
                        @endfor
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Highlights Only</label>
                    <div class="mt-1">
                        <label class="inline-flex items-center">
                            <input type="checkbox" id="highlights-only" class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <span class="ml-2">Show Only Highlights</span>
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <!-- Events Timeline -->
        <div class="p-6">
            <div class="flow-root">
                <ul role="list" class="-mb-8">
                    @foreach($events as $event)
                    <li>
                        <div class="relative pb-8">
                            @if(!$loop->last)
                            <span class="absolute top-4 left-4 -ml-px h-full w-0.5 bg-gray-200" aria-hidden="true"></span>
                            @endif
                            <div class="relative flex space-x-3">
                                <div>
                                    <span class="h-8 w-8 rounded-full {{ $event->team_id === $game->home_team_id ? 'bg-blue-500' : 'bg-red-500' }} flex items-center justify-center ring-8 ring-white">
                                        <!-- Icon based on event type -->
                                        @switch($event->type)
                                            @case('score')
                                                <svg class="h-5 w-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                                </svg>
                                                @break
                                            @case('foul')
                                                <svg class="h-5 w-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                                </svg>
                                                @break
                                            @default
                                                <svg class="h-5 w-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                        @endswitch
                                    </span>
                                </div>
                                <div class="flex min-w-0 flex-1 justify-between space-x-4 pt-1.5">
                                    <div>
                                        <p class="text-sm text-gray-500">
                                            <span class="font-medium text-gray-900">
                                                {{ $event->team_id === $game->home_team_id ? $game->homeTeam->name : $game->awayTeam->name }}
                                            </span> 
                                            {{ $event->description }}
                                        </p>
                                    </div>
                                    <div class="whitespace-nowrap text-right text-sm text-gray-500">
                                        <time datetime="{{ $event->created_at }}">{{ $event->created_at->format('H:i:s') }}</time>
                                        @if($event->is_highlight)
                                        <span class="ml-2 inline-flex items-center rounded-full bg-yellow-100 px-2.5 py-0.5 text-xs font-medium text-yellow-800">
                                            Highlight
                                        </span>
                                        @endif
                                    </div>
                                </div>
                                <div class="flex-shrink-0">
                                    <button 
                                        onclick="toggleHighlight({{ $event->id }})"
                                        class="text-gray-400 hover:text-yellow-500"
                                    >
                                        <svg class="h-5 w-5" fill="{{ $event->is_highlight ? 'currentColor' : 'none' }}" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </li>
                    @endforeach
                </ul>
            </div>
        </div>

        <!-- Pagination -->
        <div class="p-6 border-t">
            {{ $events->links() }}
        </div>
    </div>
</div>

<!-- Event Creation Modal -->
<div id="event-modal" class="hidden fixed z-10 inset-0 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            <form id="event-form" onsubmit="submitEvent(event)">
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <div class="sm:flex sm:items-start">
                        <div class="mt-3 text-center sm:mt-0 sm:text-left w-full">
                            <h3 class="text-lg leading-6 font-medium text-gray-900" id="modal-title">
                                Create New Event
                            </h3>
                            <div class="mt-4 space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Event Type</label>
                                    <select name="type" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                        <option value="score">Score</option>
                                        <option value="foul">Foul</option>
                                        <option value="timeout">Timeout</option>
                                        <option value="substitution">Substitution</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Team</label>
                                    <select name="team_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                        <option value="{{ $game->home_team_id }}">{{ $game->homeTeam->name }}</option>
                                        <option value="{{ $game->away_team_id }}">{{ $game->awayTeam->name }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Description</label>
                                    <textarea name="description" required rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"></textarea>
                                </div>
                                <div>
                                    <label class="inline-flex items-center">
                                        <input type="checkbox" name="is_highlight" class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                        <span class="ml-2">Mark as Highlight</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                    <button type="submit" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-blue-600 text-base font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:ml-3 sm:w-auto sm:text-sm">
                        Create Event
                    </button>
                    <button type="button" onclick="closeModal()" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    // WebSocket connection
    const eventSocket = new WebSocket(`${window.location.protocol === 'https:' ? 'wss:' : 'ws:'}//${window.location.host}/game/{{ $game->id }}/events`);

    eventSocket.onmessage = function(event) {
        const data = JSON.parse(event.data);
        if (data.type === 'event.created') {
            addEventToTimeline(data.event);
        } else if (data.type === 'event.updated') {
            updateEventInTimeline(data.event);
        }
    };

    function createEvent() {
        document.getElementById('event-modal').classList.remove('hidden');
    }

    function closeModal() {
        document.getElementById('event-modal').classList.add('hidden');
    }

    function submitEvent(e) {
        e.preventDefault();
        const form = e.target;
        const formData = new FormData(form);

        fetch(`/api/games/{{ $game->id }}/events`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(Object.fromEntries(formData))
        })
        .then(response => response.json())
        .then(data => {
            closeModal();
            form.reset();
        });
    }

    function toggleHighlight(eventId) {
        fetch(`/api/games/{{ $game->id }}/events/${eventId}/highlight`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            }
        });
    }

    // Filter handling
    document.getElementById('event-type').addEventListener('change', applyFilters);
    document.getElementById('team').addEventListener('change', applyFilters);
    document.getElementById('period').addEventListener('change', applyFilters);
    document.getElementById('highlights-only').addEventListener('change', applyFilters);

    function applyFilters() {
        const type = document.getElementById('event-type').value;
        const team = document.getElementById('team').value;
        const period = document.getElementById('period').value;
        const highlightsOnly = document.getElementById('highlights-only').checked;

        const url = new URL(window.location.href);
        if (type) url.searchParams.set('type', type);
        if (team) url.searchParams.set('team', team);
        if (period) url.searchParams.set('period', period);
        if (highlightsOnly) url.searchParams.set('highlights', '1');

        window.location.href = url.toString();
    }
</script>
@endpush
@endsection 