@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="md:flex md:items-center md:justify-between mb-6">
        <div class="flex-1 min-w-0">
            <h2 class="text-2xl font-bold leading-7 text-gray-900 sm:text-3xl sm:truncate">
                Advertisement Management
            </h2>
        </div>
        <div class="mt-4 flex md:mt-0 md:ml-4">
            <button 
                onclick="window.location.href='{{ route('advertisements.create') }}'"
                class="ml-3 inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
            >
                Create New Ad
            </button>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white shadow rounded-lg mb-6">
        <div class="px-4 py-5 sm:p-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700">League</label>
                    <select id="league-filter" class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm rounded-md">
                        <option value="">All Leagues</option>
                        @foreach($leagues as $league)
                        <option value="{{ $league->id }}">{{ $league->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Status</label>
                    <select id="status-filter" class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm rounded-md">
                        <option value="">All Status</option>
                        <option value="active">Active</option>
                        <option value="scheduled">Scheduled</option>
                        <option value="completed">Completed</option>
                        <option value="paused">Paused</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Type</label>
                    <select id="type-filter" class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm rounded-md">
                        <option value="">All Types</option>
                        <option value="banner">Banner</option>
                        <option value="video">Video</option>
                        <option value="overlay">Overlay</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Search</label>
                    <input 
                        type="text" 
                        id="search"
                        placeholder="Search ads..."
                        class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm rounded-md"
                    >
                </div>
            </div>
        </div>
    </div>

    <!-- Ads Grid -->
    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($advertisements as $ad)
        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="p-5">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        @if($ad->type === 'video')
                        <svg class="h-6 w-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                        </svg>
                        @elseif($ad->type === 'banner')
                        <svg class="h-6 w-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        @else
                        <svg class="h-6 w-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2" />
                        </svg>
                        @endif
                    </div>
                    <div class="ml-5 w-0 flex-1">
                        <dl>
                            <dt class="text-sm font-medium text-gray-500 truncate">
                                {{ $ad->name }}
                            </dt>
                            <dd>
                                <div class="text-lg font-medium text-gray-900">
                                    {{ $ad->league->name }}
                                </div>
                            </dd>
                        </dl>
                    </div>
                </div>
                <div class="mt-5">
                    <div class="rounded-md bg-{{ $ad->status_color }}-50 p-2">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-{{ $ad->status_color }}-400" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div class="ml-3">
                                <h3 class="text-sm font-medium text-{{ $ad->status_color }}-800">
                                    {{ ucfirst($ad->status) }}
                                </h3>
                                <div class="mt-2 text-sm text-{{ $ad->status_color }}-700">
                                    <p>{{ $ad->schedule_info }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="bg-gray-50 px-5 py-3">
                <div class="text-sm">
                    <div class="font-medium text-gray-900">Performance Metrics</div>
                    <div class="mt-1 grid grid-cols-3 gap-4">
                        <div>
                            <dt class="text-gray-500">Impressions</dt>
                            <dd class="mt-1 font-semibold">{{ number_format($ad->impressions) }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Clicks</dt>
                            <dd class="mt-1 font-semibold">{{ number_format($ad->clicks) }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">CTR</dt>
                            <dd class="mt-1 font-semibold">{{ number_format($ad->ctr, 2) }}%</dd>
                        </div>
                    </div>
                </div>
            </div>
            <div class="border-t border-gray-200 px-5 py-3">
                <div class="flex justify-end space-x-3">
                    <button 
                        onclick="window.location.href='{{ route('advertisements.edit', $ad->id) }}'"
                        class="inline-flex items-center px-3 py-1.5 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                    >
                        Edit
                    </button>
                    <button 
                        onclick="window.location.href='{{ route('advertisements.metrics', $ad->id) }}'"
                        class="inline-flex items-center px-3 py-1.5 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                    >
                        View Metrics
                    </button>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    <!-- Pagination -->
    <div class="mt-6">
        {{ $advertisements->links() }}
    </div>
</div>

@push('scripts')
<script>
    // Filter handling
    document.getElementById('league-filter').addEventListener('change', applyFilters);
    document.getElementById('status-filter').addEventListener('change', applyFilters);
    document.getElementById('type-filter').addEventListener('change', applyFilters);
    
    let searchTimeout;
    document.getElementById('search').addEventListener('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(applyFilters, 300);
    });

    function applyFilters() {
        const league = document.getElementById('league-filter').value;
        const status = document.getElementById('status-filter').value;
        const type = document.getElementById('type-filter').value;
        const search = document.getElementById('search').value;

        const url = new URL(window.location.href);
        if (league) url.searchParams.set('league', league);
        if (status) url.searchParams.set('status', status);
        if (type) url.searchParams.set('type', type);
        if (search) url.searchParams.set('search', search);

        window.location.href = url.toString();
    }

    // WebSocket for real-time updates
    const adSocket = new WebSocket(`${window.location.protocol === 'https:' ? 'wss:' : 'ws:'}//${window.location.host}/advertisements`);

    adSocket.onmessage = function(event) {
        const data = JSON.parse(event.data);
        if (data.type === 'metrics.updated') {
            updateAdMetrics(data.advertisement_id, data.metrics);
        }
    };

    function updateAdMetrics(adId, metrics) {
        const adElement = document.querySelector(`[data-ad-id="${adId}"]`);
        if (!adElement) return;

        const impressionsElement = adElement.querySelector('[data-metric="impressions"]');
        const clicksElement = adElement.querySelector('[data-metric="clicks"]');
        const ctrElement = adElement.querySelector('[data-metric="ctr"]');

        if (impressionsElement) impressionsElement.textContent = metrics.impressions.toLocaleString();
        if (clicksElement) clicksElement.textContent = metrics.clicks.toLocaleString();
        if (ctrElement) ctrElement.textContent = metrics.ctr.toFixed(2) + '%';
    }
</script>
@endpush
@endsection 