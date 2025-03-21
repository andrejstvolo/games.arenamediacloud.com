@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-gray-100">
    <!-- Analytics Navigation -->
    <nav class="bg-white shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex">
                    <div class="flex-shrink-0 flex items-center">
                        <h2 class="text-2xl font-bold text-gray-900">Analytics Dashboard</h2>
                    </div>
                </div>
                <div class="flex items-center space-x-4">
                    <!-- Date Range Selector -->
                    <select id="date-range" class="rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="7">Last 7 days</option>
                        <option value="30">Last 30 days</option>
                        <option value="90">Last 90 days</option>
                        <option value="365">Last year</option>
                    </select>
                </div>
            </div>
        </div>
    </nav>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Growth Metrics -->
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                <!-- User Growth -->
                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center justify-between">
                            <div class="flex-1">
                                <dt class="text-sm font-medium text-gray-500 truncate">User Growth</dt>
                                <dd class="mt-1 text-3xl font-semibold text-gray-900">{{ $analytics->user_growth }}%</dd>
                            </div>
                            <div class="flex items-center justify-center w-12 h-12 rounded-md {{ $analytics->user_growth >= 0 ? 'bg-green-100' : 'bg-red-100' }}">
                                <svg class="w-6 h-6 {{ $analytics->user_growth >= 0 ? 'text-green-600' : 'text-red-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                                </svg>
                            </div>
                        </div>
                        <div class="mt-5">
                            <div class="relative overflow-hidden h-2 rounded bg-gray-200">
                                <div class="absolute h-full bg-blue-600" style="width: {{ min($analytics->user_growth, 100) }}%"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Game Activity -->
                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center justify-between">
                            <div class="flex-1">
                                <dt class="text-sm font-medium text-gray-500 truncate">Game Activity</dt>
                                <dd class="mt-1 text-3xl font-semibold text-gray-900">{{ $analytics->games_per_day }} avg</dd>
                            </div>
                            <div class="flex items-center justify-center w-12 h-12 rounded-md bg-blue-100">
                                <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                </svg>
                            </div>
                        </div>
                        <p class="mt-2 text-sm text-gray-500">
                            {{ $analytics->total_games }} total games
                        </p>
                    </div>
                </div>

                <!-- Ad Performance -->
                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center justify-between">
                            <div class="flex-1">
                                <dt class="text-sm font-medium text-gray-500 truncate">Ad Performance</dt>
                                <dd class="mt-1 text-3xl font-semibold text-gray-900">{{ number_format($analytics->average_ctr, 2) }}%</dd>
                            </div>
                            <div class="flex items-center justify-center w-12 h-12 rounded-md bg-yellow-100">
                                <svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z" />
                                </svg>
                            </div>
                        </div>
                        <p class="mt-2 text-sm text-gray-500">
                            {{ number_format($analytics->total_impressions) }} impressions
                        </p>
                    </div>
                </div>

                <!-- Revenue -->
                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center justify-between">
                            <div class="flex-1">
                                <dt class="text-sm font-medium text-gray-500 truncate">Revenue</dt>
                                <dd class="mt-1 text-3xl font-semibold text-gray-900">${{ number_format($analytics->total_revenue) }}</dd>
                            </div>
                            <div class="flex items-center justify-center w-12 h-12 rounded-md bg-green-100">
                                <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                        </div>
                        <p class="mt-2 text-sm text-gray-500">
                            {{ $analytics->revenue_growth }}% from last period
                        </p>
                    </div>
                </div>
            </div>

            <!-- Charts -->
            <div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-2">
                <!-- User Activity Chart -->
                <div class="bg-white shadow rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900">User Activity</h3>
                        <div class="mt-6" style="height: 300px;">
                            <canvas id="userActivityChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Game Statistics Chart -->
                <div class="bg-white shadow rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900">Game Statistics</h3>
                        <div class="mt-6" style="height: 300px;">
                            <canvas id="gameStatsChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Detailed Analytics -->
            <div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-2">
                <!-- Top Performing Leagues -->
                <div class="bg-white shadow rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900">Top Performing Leagues</h3>
                        <div class="mt-6 flow-root">
                            <ul class="-my-5 divide-y divide-gray-200">
                                @foreach($analytics->top_leagues as $league)
                                <li class="py-4">
                                    <div class="flex items-center space-x-4">
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm font-medium text-gray-900 truncate">{{ $league->name }}</p>
                                            <p class="text-sm text-gray-500">{{ $league->total_games }} games</p>
                                        </div>
                                        <div class="flex items-center space-x-2">
                                            <span class="flex-shrink-0 text-sm text-gray-500">{{ $league->engagement_rate }}% engagement</span>
                                            <svg class="h-5 w-5 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                            </svg>
                                        </div>
                                    </div>
                                </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Advertisement Performance -->
                <div class="bg-white shadow rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900">Advertisement Performance</h3>
                        <div class="mt-6 flow-root">
                            <ul class="-my-5 divide-y divide-gray-200">
                                @foreach($analytics->top_ads as $ad)
                                <li class="py-4">
                                    <div class="flex items-center space-x-4">
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm font-medium text-gray-900 truncate">{{ $ad->name }}</p>
                                            <p class="text-sm text-gray-500">{{ number_format($ad->impressions) }} impressions</p>
                                        </div>
                                        <div class="flex items-center space-x-2">
                                            <span class="flex-shrink-0 text-sm text-gray-500">{{ number_format($ad->ctr, 2) }}% CTR</span>
                                            <div class="relative w-16 h-2 bg-gray-200 rounded">
                                                <div class="absolute h-full bg-blue-600 rounded" style="width: {{ min($ad->ctr, 100) }}%"></div>
                                            </div>
                                        </div>
                                    </div>
                                </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- System Performance -->
            <div class="mt-8">
                <div class="bg-white shadow rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900">System Performance</h3>
                        <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <!-- Server Response Time -->
                            <div class="bg-gray-50 rounded-lg p-4">
                                <div class="flex items-center justify-between">
                                    <h4 class="text-sm font-medium text-gray-900">Response Time</h4>
                                    <span class="text-sm text-gray-500">{{ $analytics->avg_response_time }}ms</span>
                                </div>
                                <div class="mt-2 relative pt-1">
                                    <div class="overflow-hidden h-2 text-xs flex rounded bg-gray-200">
                                        <div class="shadow-none flex flex-col text-center whitespace-nowrap text-white justify-center bg-blue-500"
                                            style="width: {{ min(($analytics->avg_response_time / 1000) * 100, 100) }}%"></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Error Rate -->
                            <div class="bg-gray-50 rounded-lg p-4">
                                <div class="flex items-center justify-between">
                                    <h4 class="text-sm font-medium text-gray-900">Error Rate</h4>
                                    <span class="text-sm text-gray-500">{{ number_format($analytics->error_rate, 2) }}%</span>
                                </div>
                                <div class="mt-2 relative pt-1">
                                    <div class="overflow-hidden h-2 text-xs flex rounded bg-gray-200">
                                        <div class="shadow-none flex flex-col text-center whitespace-nowrap text-white justify-center {{ $analytics->error_rate < 1 ? 'bg-green-500' : 'bg-red-500' }}"
                                            style="width: {{ min($analytics->error_rate, 100) }}%"></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Cache Hit Rate -->
                            <div class="bg-gray-50 rounded-lg p-4">
                                <div class="flex items-center justify-between">
                                    <h4 class="text-sm font-medium text-gray-900">Cache Hit Rate</h4>
                                    <span class="text-sm text-gray-500">{{ number_format($analytics->cache_hit_rate, 2) }}%</span>
                                </div>
                                <div class="mt-2 relative pt-1">
                                    <div class="overflow-hidden h-2 text-xs flex rounded bg-gray-200">
                                        <div class="shadow-none flex flex-col text-center whitespace-nowrap text-white justify-center bg-green-500"
                                            style="width: {{ min($analytics->cache_hit_rate, 100) }}%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // User Activity Chart
    const userActivityCtx = document.getElementById('userActivityChart').getContext('2d');
    new Chart(userActivityCtx, {
        type: 'line',
        data: {
            labels: {!! json_encode($analytics->user_activity_labels) !!},
            datasets: [{
                label: 'Active Users',
                data: {!! json_encode($analytics->user_activity_data) !!},
                borderColor: '#3B82F6',
                tension: 0.4,
                fill: false
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });

    // Game Statistics Chart
    const gameStatsCtx = document.getElementById('gameStatsChart').getContext('2d');
    new Chart(gameStatsCtx, {
        type: 'bar',
        data: {
            labels: {!! json_encode($analytics->game_stats_labels) !!},
            datasets: [{
                label: 'Games per Day',
                data: {!! json_encode($analytics->game_stats_data) !!},
                backgroundColor: '#60A5FA',
                borderColor: '#3B82F6',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });

    // Date Range Change Handler
    document.getElementById('date-range').addEventListener('change', function() {
        window.location.href = `{{ route('admin.analytics') }}?range=${this.value}`;
    });
});
</script>
@endpush
@endsection 