@extends('layouts.app')

@section('title', $league->name . ' Settings')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="md:flex md:items-center md:justify-between">
            <div class="flex-1 min-w-0">
                <h2 class="text-2xl font-bold leading-7 text-gray-900 sm:text-3xl sm:truncate">
                    League Settings
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    Configure settings for {{ $league->name }}
                </p>
            </div>
            <div class="mt-4 flex md:mt-0 md:ml-4">
                <a href="{{ route('leagues.dashboard', $league) }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                    Back to Dashboard
                </a>
            </div>
        </div>

        <!-- Settings Form -->
        <form action="{{ route('leagues.updateSettings', $league) }}" method="POST" class="mt-6">
            @csrf
            @method('PUT')

            <div class="shadow sm:rounded-md sm:overflow-hidden">
                <div class="px-4 py-5 bg-white space-y-6 sm:p-6">
                    <!-- General Settings -->
                    <div>
                        <h3 class="text-lg font-medium leading-6 text-gray-900">General Settings</h3>
                        <div class="mt-6 grid grid-cols-1 gap-y-6 gap-x-4 sm:grid-cols-6">
                            <div class="sm:col-span-4">
                                <label for="display_name" class="block text-sm font-medium text-gray-700">
                                    Display Name
                                </label>
                                <div class="mt-1">
                                    <input type="text" name="display_name" id="display_name" value="{{ $league->display_name }}" class="shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-sm border-gray-300 rounded-md">
                                </div>
                            </div>

                            <div class="sm:col-span-4">
                                <label for="description" class="block text-sm font-medium text-gray-700">
                                    Description
                                </label>
                                <div class="mt-1">
                                    <textarea id="description" name="description" rows="3" class="shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-sm border-gray-300 rounded-md">{{ $league->description }}</textarea>
                                </div>
                            </div>

                            <div class="sm:col-span-3">
                                <label for="timezone" class="block text-sm font-medium text-gray-700">
                                    Timezone
                                </label>
                                <div class="mt-1">
                                    <select id="timezone" name="timezone" class="shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-sm border-gray-300 rounded-md">
                                        @foreach($timezones as $tz)
                                            <option value="{{ $tz }}" {{ $league->timezone === $tz ? 'selected' : '' }}>
                                                {{ $tz }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Broadcast Settings -->
                    <div class="pt-6">
                        <h3 class="text-lg font-medium leading-6 text-gray-900">Broadcast Settings</h3>
                        <div class="mt-6 grid grid-cols-1 gap-y-6 gap-x-4 sm:grid-cols-6">
                            <div class="sm:col-span-3">
                                <label for="default_stream_quality" class="block text-sm font-medium text-gray-700">
                                    Default Stream Quality
                                </label>
                                <div class="mt-1">
                                    <select id="default_stream_quality" name="broadcast_settings[default_stream_quality]" class="shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-sm border-gray-300 rounded-md">
                                        <option value="1080p" {{ $league->broadcast_settings['default_stream_quality'] === '1080p' ? 'selected' : '' }}>1080p</option>
                                        <option value="720p" {{ $league->broadcast_settings['default_stream_quality'] === '720p' ? 'selected' : '' }}>720p</option>
                                        <option value="480p" {{ $league->broadcast_settings['default_stream_quality'] === '480p' ? 'selected' : '' }}>480p</option>
                                        <option value="360p" {{ $league->broadcast_settings['default_stream_quality'] === '360p' ? 'selected' : '' }}>360p</option>
                                    </select>
                                </div>
                            </div>

                            <div class="sm:col-span-3">
                                <label for="max_bitrate" class="block text-sm font-medium text-gray-700">
                                    Maximum Bitrate (kbps)
                                </label>
                                <div class="mt-1">
                                    <input type="number" name="broadcast_settings[max_bitrate]" id="max_bitrate" value="{{ $league->broadcast_settings['max_bitrate'] }}" class="shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-sm border-gray-300 rounded-md">
                                </div>
                            </div>

                            <div class="sm:col-span-6">
                                <div class="flex items-start">
                                    <div class="flex items-center h-5">
                                        <input id="enable_dvr" name="broadcast_settings[enable_dvr]" type="checkbox" {{ $league->broadcast_settings['enable_dvr'] ? 'checked' : '' }} class="focus:ring-indigo-500 h-4 w-4 text-indigo-600 border-gray-300 rounded">
                                    </div>
                                    <div class="ml-3 text-sm">
                                        <label for="enable_dvr" class="font-medium text-gray-700">Enable DVR</label>
                                        <p class="text-gray-500">Allow viewers to pause and rewind live streams</p>
                                    </div>
                                </div>
                            </div>

                            <div class="sm:col-span-6">
                                <div class="flex items-start">
                                    <div class="flex items-center h-5">
                                        <input id="enable_chat" name="broadcast_settings[enable_chat]" type="checkbox" {{ $league->broadcast_settings['enable_chat'] ? 'checked' : '' }} class="focus:ring-indigo-500 h-4 w-4 text-indigo-600 border-gray-300 rounded">
                                    </div>
                                    <div class="ml-3 text-sm">
                                        <label for="enable_chat" class="font-medium text-gray-700">Enable Live Chat</label>
                                        <p class="text-gray-500">Allow viewers to chat during live broadcasts</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Advertisement Settings -->
                    <div class="pt-6">
                        <h3 class="text-lg font-medium leading-6 text-gray-900">Advertisement Settings</h3>
                        <div class="mt-6 grid grid-cols-1 gap-y-6 gap-x-4 sm:grid-cols-6">
                            <div class="sm:col-span-3">
                                <label for="ad_frequency" class="block text-sm font-medium text-gray-700">
                                    Ad Frequency (minutes)
                                </label>
                                <div class="mt-1">
                                    <input type="number" name="ad_settings[frequency]" id="ad_frequency" value="{{ $league->ad_settings['frequency'] }}" class="shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-sm border-gray-300 rounded-md">
                                </div>
                            </div>

                            <div class="sm:col-span-3">
                                <label for="max_ad_duration" class="block text-sm font-medium text-gray-700">
                                    Maximum Ad Duration (seconds)
                                </label>
                                <div class="mt-1">
                                    <input type="number" name="ad_settings[max_duration]" id="max_ad_duration" value="{{ $league->ad_settings['max_duration'] }}" class="shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-sm border-gray-300 rounded-md">
                                </div>
                            </div>

                            <div class="sm:col-span-6">
                                <div class="flex items-start">
                                    <div class="flex items-center h-5">
                                        <input id="skip_ads" name="ad_settings[skippable]" type="checkbox" {{ $league->ad_settings['skippable'] ? 'checked' : '' }} class="focus:ring-indigo-500 h-4 w-4 text-indigo-600 border-gray-300 rounded">
                                    </div>
                                    <div class="ml-3 text-sm">
                                        <label for="skip_ads" class="font-medium text-gray-700">Allow Ad Skipping</label>
                                        <p class="text-gray-500">Allow viewers to skip ads after a certain duration</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Integration Settings -->
                    <div class="pt-6">
                        <h3 class="text-lg font-medium leading-6 text-gray-900">FIBA API Integration</h3>
                        <div class="mt-6 grid grid-cols-1 gap-y-6 gap-x-4 sm:grid-cols-6">
                            <div class="sm:col-span-4">
                                <label for="api_key" class="block text-sm font-medium text-gray-700">
                                    API Key
                                </label>
                                <div class="mt-1">
                                    <input type="password" name="integration_settings[fiba_api_key]" id="api_key" value="{{ $league->integration_settings['fiba_api_key'] }}" class="shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-sm border-gray-300 rounded-md">
                                </div>
                            </div>

                            <div class="sm:col-span-4">
                                <label for="sync_interval" class="block text-sm font-medium text-gray-700">
                                    Data Sync Interval (minutes)
                                </label>
                                <div class="mt-1">
                                    <input type="number" name="integration_settings[sync_interval]" id="sync_interval" value="{{ $league->integration_settings['sync_interval'] }}" class="shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-sm border-gray-300 rounded-md">
                                </div>
                            </div>

                            <div class="sm:col-span-6">
                                <div class="flex items-start">
                                    <div class="flex items-center h-5">
                                        <input id="auto_sync" name="integration_settings[auto_sync]" type="checkbox" {{ $league->integration_settings['auto_sync'] ? 'checked' : '' }} class="focus:ring-indigo-500 h-4 w-4 text-indigo-600 border-gray-300 rounded">
                                    </div>
                                    <div class="ml-3 text-sm">
                                        <label for="auto_sync" class="font-medium text-gray-700">Enable Automatic Sync</label>
                                        <p class="text-gray-500">Automatically sync data with FIBA API at the specified interval</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="px-4 py-3 bg-gray-50 text-right sm:px-6">
                    <button type="submit" class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                        Save Settings
                    </button>
                </div>
            </div>
        </form>

        <!-- Danger Zone -->
        <div class="mt-10">
            <h3 class="text-lg font-medium leading-6 text-red-700">Danger Zone</h3>
            <div class="mt-4 bg-white shadow sm:rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <h3 class="text-lg leading-6 font-medium text-gray-900">Delete League</h3>
                    <div class="mt-2 max-w-xl text-sm text-gray-500">
                        <p>Once you delete a league, all of its data will be permanently removed. This action cannot be undone.</p>
                    </div>
                    <div class="mt-5">
                        <form action="{{ route('leagues.destroy', $league) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex items-center justify-center px-4 py-2 border border-transparent font-medium rounded-md text-red-700 bg-red-100 hover:bg-red-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 sm:text-sm" onclick="return confirm('Are you sure you want to delete this league? This action cannot be undone.')">
                                Delete League
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    // Form validation and dynamic behavior
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.querySelector('form');
        
        form.addEventListener('submit', function(e) {
            const apiKey = document.getElementById('api_key').value;
            const autoSync = document.getElementById('auto_sync').checked;
            
            if (autoSync && !apiKey) {
                e.preventDefault();
                alert('API Key is required when automatic sync is enabled');
            }
        });

        // Toggle sync interval input based on auto sync checkbox
        const autoSyncCheckbox = document.getElementById('auto_sync');
        const syncIntervalInput = document.getElementById('sync_interval');
        
        function toggleSyncInterval() {
            syncIntervalInput.disabled = !autoSyncCheckbox.checked;
        }
        
        autoSyncCheckbox.addEventListener('change', toggleSyncInterval);
        toggleSyncInterval();
    });
</script>
@endpush
@endsection 