# Sports Broadcast Platform API Documentation

## Overview

The Sports Broadcast Platform API provides programmatic access to game data, league information, and real-time events. This RESTful API uses JSON for request and response payloads and OAuth2 for authentication.

## Authentication

### OAuth2 Authentication

The API uses OAuth2 for secure authentication. To access the API, you need to:

1. Register your application to obtain API credentials
2. Use the credentials to obtain an access token
3. Include the access token in your API requests

```bash
# Example: Obtaining an access token
curl -X POST https://api.sportsbroadcast.com/oauth/token \
  -d "grant_type=client_credentials" \
  -d "client_id=YOUR_CLIENT_ID" \
  -d "client_secret=YOUR_CLIENT_SECRET"
```

### API Keys

For WebSocket connections and real-time updates, you'll need an API key:

```javascript
const connection = new WebSocket('wss://ws.sportsbroadcast.com', {
    headers: {
        'Authorization': 'Bearer YOUR_API_KEY'
    }
});
```

## Rate Limiting

- Free tier: 1000 requests per hour
- Premium tier: 10000 requests per hour
- Enterprise tier: Custom limits

Rate limit headers are included in all API responses:
- `X-RateLimit-Limit`: Total requests allowed
- `X-RateLimit-Remaining`: Remaining requests
- `X-RateLimit-Reset`: Time until limit resets

## Endpoints

### League Management

#### Get All Leagues

```http
GET /api/v1/leagues
```

Parameters:
- `page` (optional): Page number for pagination
- `per_page` (optional): Items per page (default: 20)
- `status` (optional): Filter by league status

Response:
```json
{
    "data": [
        {
            "id": 1,
            "name": "Premier League",
            "status": "active",
            "teams_count": 20,
            "current_season": "2023-2024",
            "created_at": "2023-01-01T00:00:00Z",
            "updated_at": "2023-01-01T00:00:00Z"
        }
    ],
    "meta": {
        "current_page": 1,
        "total_pages": 5,
        "total_items": 100
    }
}
```

#### Get League Details

```http
GET /api/v1/leagues/{id}
```

Response includes detailed league information, including teams and current standings.

### Team Management

#### Get Teams in League

```http
GET /api/v1/leagues/{league_id}/teams
```

Parameters:
- `page` (optional): Page number
- `per_page` (optional): Items per page
- `status` (optional): Team status filter

#### Get Team Details

```http
GET /api/v1/teams/{id}
```

Includes team statistics, roster, and recent game results.

### Game Management

#### Get Live Games

```http
GET /api/v1/games/live
```

Returns all currently active games with real-time scores and statistics.

#### Get Game Events

```http
GET /api/v1/games/{game_id}/events
```

Parameters:
- `type` (optional): Filter by event type
- `period` (optional): Filter by game period
- `highlights_only` (optional): Show only highlight events

#### Update Game Score

```http
PUT /api/v1/games/{game_id}/score
```

Requires authentication with appropriate permissions.

Request body:
```json
{
    "home_score": 82,
    "away_score": 78,
    "period": 4,
    "time_remaining": "02:30"
}
```

### Advertisement Management

#### Get Advertisement Performance

```http
GET /api/v1/advertisements/{id}/metrics
```

Returns detailed metrics including impressions, clicks, and CTR.

#### Create Advertisement

```http
POST /api/v1/advertisements
```

Request body:
```json
{
    "name": "Halftime Sponsor",
    "type": "banner",
    "content_url": "https://example.com/ad.jpg",
    "target_leagues": [1, 2],
    "start_date": "2024-01-01",
    "end_date": "2024-12-31"
}
```

## WebSocket Events

### Game Score Updates

```javascript
// Subscribe to game score updates
Echo.private(`game.${gameId}`)
    .listen('GameScoreUpdated', (e) => {
        console.log('New score:', e.home_score, e.away_score);
    });
```

### Game Events

```javascript
// Subscribe to game events
Echo.private(`game.${gameId}.events`)
    .listen('GameEventCreated', (e) => {
        console.log('New event:', e.type, e.description);
    });
```

### Advertisement Metrics

```javascript
// Subscribe to ad performance updates
Echo.private(`advertisement.${adId}`)
    .listen('AdvertisementMetricsUpdated', (e) => {
        console.log('Updated metrics:', e.impressions, e.clicks);
    });
```

## Error Handling

The API uses standard HTTP response codes:

- 200: Success
- 201: Created
- 400: Bad Request
- 401: Unauthorized
- 403: Forbidden
- 404: Not Found
- 422: Validation Error
- 429: Too Many Requests
- 500: Server Error

Error responses include detailed messages:

```json
{
    "error": {
        "code": "validation_error",
        "message": "The given data was invalid.",
        "details": {
            "name": ["The name field is required."]
        }
    }
}
```

## SDK Libraries

Official SDK libraries are available for:

- PHP: `composer require sportsbroadcast/php-sdk`
- JavaScript: `npm install @sportsbroadcast/js-sdk`
- Python: `pip install sportsbroadcast-python`

## Examples

### PHP Example

```php
use SportsBroadcast\Client;

$client = new Client('YOUR_API_KEY');

// Get live games
$liveGames = $client->games->live();

// Update game score
$client->games->updateScore($gameId, [
    'home_score' => 82,
    'away_score' => 78
]);
```

### JavaScript Example

```javascript
import { SportsClient } from '@sportsbroadcast/js-sdk';

const client = new SportsClient('YOUR_API_KEY');

// Subscribe to game events
client.subscribeToGame(gameId, {
    onScoreUpdate: (score) => {
        console.log('New score:', score);
    },
    onEvent: (event) => {
        console.log('New event:', event);
    }
});
```

## Support

For API support and questions:
- Email: api-support@sportsbroadcast.com
- Developer Forum: https://developers.sportsbroadcast.com
- Status Page: https://status.sportsbroadcast.com 