'nca' => [
    'api_url' => env('NCA_API_URL', 'https://api.nocodearchitects.com/v1'),
    'api_key' => env('NCA_API_KEY'),
    'storage_path' => env('NCA_STORAGE_PATH', 'captions'),
],

'antmedia' => [
    'api_url' => env('ANTMEDIA_API_URL', 'https://api.antmedia.io/v1'),
    'api_key' => env('ANTMEDIA_API_KEY'),
    'monitoring_interval' => env('ANTMEDIA_MONITORING_INTERVAL', 60), // seconds
    'health_thresholds' => [
        'cpu_warning' => env('ANTMEDIA_CPU_WARNING_THRESHOLD', 80),
        'cpu_critical' => env('ANTMEDIA_CPU_CRITICAL_THRESHOLD', 90),
        'memory_warning' => env('ANTMEDIA_MEMORY_WARNING_THRESHOLD', 80),
        'memory_critical' => env('ANTMEDIA_MEMORY_CRITICAL_THRESHOLD', 90),
        'network_warning' => env('ANTMEDIA_NETWORK_WARNING_THRESHOLD', 80),
        'network_critical' => env('ANTMEDIA_NETWORK_CRITICAL_THRESHOLD', 90),
        'latency_warning' => env('ANTMEDIA_LATENCY_WARNING_THRESHOLD', 2000),
        'latency_critical' => env('ANTMEDIA_LATENCY_CRITICAL_THRESHOLD', 5000),
        'packet_loss_warning' => env('ANTMEDIA_PACKET_LOSS_WARNING_THRESHOLD', 5),
        'packet_loss_critical' => env('ANTMEDIA_PACKET_LOSS_CRITICAL_THRESHOLD', 10),
    ],
], 