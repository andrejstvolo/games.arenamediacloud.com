@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-gray-100">
    <div class="py-10">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
                <div class="p-6 sm:px-20 bg-white border-b border-gray-200">
                    <div class="mt-8 text-2xl">
                        Notification Preferences
                    </div>

                    <div class="mt-6 text-gray-500">
                        Manage how you receive notifications from the Sports Broadcast Platform.
                    </div>
                </div>

                <div class="bg-gray-200 bg-opacity-25 grid grid-cols-1 md:grid-cols-2">
                    <form method="POST" action="{{ route('profile.notifications.update') }}" class="p-6">
                        @csrf
                        @method('PUT')

                        <!-- Game Notifications -->
                        <div class="mb-8">
                            <h3 class="text-lg font-medium text-gray-900">Game Notifications</h3>
                            
                            <div class="mt-4 space-y-4">
                                <div class="flex items-start">
                                    <div class="flex items-center h-5">
                                        <input id="game_starting" name="preferences[game_starting]" type="checkbox"
                                            class="focus:ring-blue-500 h-4 w-4 text-blue-600 border-gray-300 rounded"
                                            {{ $preferences['game_starting'] ?? false ? 'checked' : '' }}>
                                    </div>
                                    <div class="ml-3 text-sm">
                                        <label for="game_starting" class="font-medium text-gray-700">Game Starting Alerts</label>
                                        <p class="text-gray-500">Receive notifications when games you follow are about to start.</p>
                                    </div>
                                </div>

                                <div class="flex items-start">
                                    <div class="flex items-center h-5">
                                        <input id="game_highlights" name="preferences[game_highlights]" type="checkbox"
                                            class="focus:ring-blue-500 h-4 w-4 text-blue-600 border-gray-300 rounded"
                                            {{ $preferences['game_highlights'] ?? false ? 'checked' : '' }}>
                                    </div>
                                    <div class="ml-3 text-sm">
                                        <label for="game_highlights" class="font-medium text-gray-700">Game Highlights</label>
                                        <p class="text-gray-500">Get notified about important moments and highlights.</p>
                                    </div>
                                </div>

                                <div class="flex items-start">
                                    <div class="flex items-center h-5">
                                        <input id="game_ended" name="preferences[game_ended]" type="checkbox"
                                            class="focus:ring-blue-500 h-4 w-4 text-blue-600 border-gray-300 rounded"
                                            {{ $preferences['game_ended'] ?? false ? 'checked' : '' }}>
                                    </div>
                                    <div class="ml-3 text-sm">
                                        <label for="game_ended" class="font-medium text-gray-700">Game End Results</label>
                                        <p class="text-gray-500">Receive final scores and game summaries.</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- League Notifications -->
                        <div class="mb-8">
                            <h3 class="text-lg font-medium text-gray-900">League Notifications</h3>
                            
                            <div class="mt-4 space-y-4">
                                <div class="flex items-start">
                                    <div class="flex items-center h-5">
                                        <input id="league_updates" name="preferences[league_updates]" type="checkbox"
                                            class="focus:ring-blue-500 h-4 w-4 text-blue-600 border-gray-300 rounded"
                                            {{ $preferences['league_updates'] ?? false ? 'checked' : '' }}>
                                    </div>
                                    <div class="ml-3 text-sm">
                                        <label for="league_updates" class="font-medium text-gray-700">League Updates</label>
                                        <p class="text-gray-500">Stay informed about league news and announcements.</p>
                                    </div>
                                </div>

                                <div class="flex items-start">
                                    <div class="flex items-center h-5">
                                        <input id="standings_updates" name="preferences[standings_updates]" type="checkbox"
                                            class="focus:ring-blue-500 h-4 w-4 text-blue-600 border-gray-300 rounded"
                                            {{ $preferences['standings_updates'] ?? false ? 'checked' : '' }}>
                                    </div>
                                    <div class="ml-3 text-sm">
                                        <label for="standings_updates" class="font-medium text-gray-700">Standings Updates</label>
                                        <p class="text-gray-500">Get notified about changes in league standings.</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Advertisement Notifications -->
                        <div class="mb-8">
                            <h3 class="text-lg font-medium text-gray-900">Advertisement Notifications</h3>
                            
                            <div class="mt-4 space-y-4">
                                <div class="flex items-start">
                                    <div class="flex items-center h-5">
                                        <input id="ad_performance" name="preferences[ad_performance]" type="checkbox"
                                            class="focus:ring-blue-500 h-4 w-4 text-blue-600 border-gray-300 rounded"
                                            {{ $preferences['ad_performance'] ?? false ? 'checked' : '' }}>
                                    </div>
                                    <div class="ml-3 text-sm">
                                        <label for="ad_performance" class="font-medium text-gray-700">Performance Updates</label>
                                        <p class="text-gray-500">Receive updates about your advertisement performance.</p>
                                    </div>
                                </div>

                                <div class="flex items-start">
                                    <div class="flex items-center h-5">
                                        <input id="campaign_ending" name="preferences[campaign_ending]" type="checkbox"
                                            class="focus:ring-blue-500 h-4 w-4 text-blue-600 border-gray-300 rounded"
                                            {{ $preferences['campaign_ending'] ?? false ? 'checked' : '' }}>
                                    </div>
                                    <div class="ml-3 text-sm">
                                        <label for="campaign_ending" class="font-medium text-gray-700">Campaign End Alerts</label>
                                        <p class="text-gray-500">Get notified when your campaigns are ending soon.</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Email Frequency -->
                        <div class="mb-8">
                            <h3 class="text-lg font-medium text-gray-900">Email Frequency</h3>
                            
                            <div class="mt-4">
                                <select name="preferences[email_frequency]" class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm rounded-md">
                                    <option value="immediate" {{ ($preferences['email_frequency'] ?? '') === 'immediate' ? 'selected' : '' }}>
                                        Send immediately
                                    </option>
                                    <option value="daily" {{ ($preferences['email_frequency'] ?? '') === 'daily' ? 'selected' : '' }}>
                                        Daily digest
                                    </option>
                                    <option value="weekly" {{ ($preferences['email_frequency'] ?? '') === 'weekly' ? 'selected' : '' }}>
                                        Weekly summary
                                    </option>
                                </select>
                            </div>
                        </div>

                        <div class="flex items-center justify-end mt-8">
                            <button type="submit" class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 active:bg-blue-900 focus:outline-none focus:border-blue-900 focus:ring focus:ring-blue-300 disabled:opacity-25 transition">
                                Save Preferences
                            </button>
                        </div>
                    </form>

                    <!-- Quick Settings -->
                    <div class="p-6 border-t border-gray-200 md:border-t-0 md:border-l">
                        <h3 class="text-lg font-medium text-gray-900">Quick Settings</h3>
                        
                        <div class="mt-6 space-y-6">
                            <button onclick="enableAll()" class="w-full inline-flex items-center px-4 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700 active:bg-green-900 focus:outline-none focus:border-green-900 focus:ring focus:ring-green-300 disabled:opacity-25 transition">
                                Enable All Notifications
                            </button>

                            <button onclick="disableAll()" class="w-full inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700 active:bg-red-900 focus:outline-none focus:border-red-900 focus:ring focus:ring-red-300 disabled:opacity-25 transition">
                                Disable All Notifications
                            </button>

                            <button onclick="restoreDefaults()" class="w-full inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 active:bg-gray-900 focus:outline-none focus:border-gray-900 focus:ring focus:ring-gray-300 disabled:opacity-25 transition">
                                Restore Defaults
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function enableAll() {
    document.querySelectorAll('input[type="checkbox"]').forEach(checkbox => {
        checkbox.checked = true;
    });
}

function disableAll() {
    document.querySelectorAll('input[type="checkbox"]').forEach(checkbox => {
        checkbox.checked = false;
    });
}

function restoreDefaults() {
    const defaults = {
        game_starting: true,
        game_highlights: true,
        game_ended: true,
        league_updates: true,
        standings_updates: false,
        ad_performance: true,
        campaign_ending: true
    };

    Object.entries(defaults).forEach(([key, value]) => {
        const checkbox = document.getElementById(key);
        if (checkbox) {
            checkbox.checked = value;
        }
    });

    document.querySelector('select[name="preferences[email_frequency]"]').value = 'immediate';
}
</script>
@endpush
@endsection 