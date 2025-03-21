# Streaming Infrastructure Management

## Overview

This platform serves as a management system for controlling the Arena HD streaming infrastructure. It manages and coordinates streaming operations between ingest and origin servers, handling stream routing, processing, and distribution.

### Infrastructure Components

#### Ingest Server (in.arenahd.eu)
- Entry point for all incoming video feeds:
  - Professional cameras
  - Mobile devices
  - External sources
- Feed Processing:
  - vMix/OBS processing and production
  - Stream composition and effects
  - Quality control and monitoring

#### Origin Server (origin.arenahd.eu)
- Distribution hub for processed streams
- Handles stream delivery to:
  - Social networks (Facebook, YouTube)
  - External providers and clients
  - Content delivery networks

## Management Features

### Stream Control
- Start/stop stream ingestion
- Monitor ingest health and status
- Control vMix/OBS operations via API
- Manage stream routing and distribution

### Distribution Management
- Configure output destinations:
  - Social media platforms
  - External providers
  - Client networks
- Control stream quality parameters
- Manage stream keys and access tokens

### Monitoring
- Real-time ingest status
- Stream processing health
- Distribution status
- Error detection and alerts

## API Integration

### Ingest Server Control
```php
// Control stream ingestion
POST /api/streams/games/{game}/ingest
{
    "source_type": "camera|mobile|external",
    "processing_type": "vmix|obs",
    "ingest_settings": {
        "quality": "high|medium|low",
        "audio": true|false
    }
}

// Get ingest status
GET /api/streams/games/{game}/ingest/status
```

### Origin Server Control
```php
// Manage stream distribution
POST /api/streams/games/{game}/distribute
{
    "destinations": [
        {
            "type": "facebook",
            "stream_key": "fb_key",
            "quality": "720p"
        },
        {
            "type": "youtube",
            "stream_key": "yt_key",
            "quality": "1080p"
        }
    ]
}

// Get distribution status
GET /api/streams/games/{game}/distribute/status
```

## Configuration

### Environment Setup
```env
# Streaming Servers
INGEST_SERVER_URL=https://in.arenahd.eu
INGEST_API_KEY=your_key_here
ORIGIN_SERVER_URL=https://origin.arenahd.eu
ORIGIN_API_KEY=your_key_here

# Processing Software
VMIX_API_URL=http://vmix:8088/api
OBS_WEBSOCKET_URL=ws://obs:4455
```

### Stream Processing Settings
```php
// config/streaming.php
return [
    'processing' => [
        'vmix' => [
            'api_url' => env('VMIX_API_URL'),
            'presets' => [
                'standard' => [...],
                'high_quality' => [...],
            ]
        ],
        'obs' => [
            'websocket_url' => env('OBS_WEBSOCKET_URL'),
            'scenes' => [...]
        ]
    ],
    'distribution' => [
        'platforms' => [
            'facebook' => [...],
            'youtube' => [...],
            'custom' => [...]
        ]
    ]
];
```

## Security

### API Authentication
- Secure API key management
- Role-based access control
- Operation logging and auditing

### Stream Security
- Secure key distribution
- Access token management
- Connection encryption

## Error Handling

### Common Scenarios
1. Ingest connection failures
2. Processing software issues
3. Distribution endpoint errors
4. Network connectivity problems

### Error Response Format
```json
{
    "error": "Error type",
    "message": "Detailed error message",
    "component": "ingest|process|distribute",
    "code": "ERROR_CODE"
}
```

## Best Practices

1. **Stream Management**
   - Regular health checks
   - Automated error recovery
   - Backup stream paths

2. **Quality Control**
   - Input validation
   - Signal monitoring
   - Quality assurance checks

3. **Distribution**
   - Endpoint verification
   - Bandwidth monitoring
   - Fallback handling

4. **Security**
   - Regular key rotation
   - Access auditing
   - Secure credential storage

5. **Monitoring**
   - Component status tracking
   - Error logging
   - Performance metrics
   - Resource utilization 