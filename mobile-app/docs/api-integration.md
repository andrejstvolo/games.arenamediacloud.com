# API Integration Guide

## Overview
This document outlines the integration between the Arena Media Cloud Mobile App and the Arena Media Cloud API. It provides detailed information about authentication, endpoints, and data handling.

## Authentication

### API Authentication Flow
1. **Initial Authentication**
   ```http
   POST /api/auth/login
   Content-Type: application/json
   
   {
     "email": "user@example.com",
     "password": "password"
   }
   ```

2. **Token Management**
   - Access Token: Short-lived (15 minutes)
   - Refresh Token: Long-lived (7 days)
   - Token Storage: Secure storage (Keychain/Keystore)

3. **Token Refresh**
   ```http
   POST /api/auth/refresh
   Authorization: Bearer {refresh_token}
   ```

### Social Authentication
- Google Sign-In
- Apple Sign-In
- Facebook Login

## API Endpoints

### Live Streaming
```http
# Get available streams
GET /api/streams
Authorization: Bearer {token}

# Get stream details
GET /api/streams/{stream_id}
Authorization: Bearer {token}

# Get stream health
GET /api/streams/{stream_id}/health
Authorization: Bearer {token}
```

### Games
```http
# Get games list
GET /api/games
Authorization: Bearer {token}

# Get game details
GET /api/games/{game_id}
Authorization: Bearer {token}

# Get game statistics
GET /api/games/{game_id}/stats
Authorization: Bearer {token}
```

### Highlights
```http
# Get highlights list
GET /api/highlights
Authorization: Bearer {token}

# Get highlight details
GET /api/highlights/{highlight_id}
Authorization: Bearer {token}

# Request highlight download
POST /api/highlights/{highlight_id}/download
Authorization: Bearer {token}
```

### User Management
```http
# Get user profile
GET /api/user/profile
Authorization: Bearer {token}

# Update user profile
PUT /api/user/profile
Authorization: Bearer {token}

# Get user preferences
GET /api/user/preferences
Authorization: Bearer {token}
```

## WebSocket Integration

### Real-time Updates
```javascript
// WebSocket connection
const ws = new WebSocket('wss://api.arenamediacloud.com/ws');

// Event handlers
ws.onmessage = (event) => {
  const data = JSON.parse(event.data);
  handleWebSocketMessage(data);
};

// Message types
const WS_MESSAGE_TYPES = {
  STREAM_UPDATE: 'stream_update',
  GAME_UPDATE: 'game_update',
  NOTIFICATION: 'notification'
};
```

## Error Handling

### HTTP Status Codes
- 200: Success
- 201: Created
- 400: Bad Request
- 401: Unauthorized
- 403: Forbidden
- 404: Not Found
- 429: Too Many Requests
- 500: Internal Server Error

### Error Response Format
```json
{
  "error": {
    "code": "ERROR_CODE",
    "message": "Error message",
    "details": {}
  }
}
```

## Rate Limiting

### Limits
- 100 requests per minute per user
- 1000 requests per hour per user
- WebSocket connections: 1 per user

### Rate Limit Headers
```http
X-RateLimit-Limit: 100
X-RateLimit-Remaining: 95
X-RateLimit-Reset: 1623456789
```

## Caching Strategy

### Response Caching
- GET requests: 5 minutes
- Stream data: 30 seconds
- User data: 1 hour

### Cache Headers
```http
Cache-Control: public, max-age=300
ETag: "33a64df551425fcc55e4d42a148795d9f25f89d4"
```

## Security Considerations

### Data Encryption
- TLS 1.3 for all API communications
- AES-256 for sensitive data
- Certificate pinning

### API Key Management
- Secure storage in Keychain/Keystore
- Key rotation every 90 days
- Environment-based keys

## Testing

### API Testing
```javascript
// Example test
describe('API Integration', () => {
  it('should authenticate user', async () => {
    const response = await api.login({
      email: 'test@example.com',
      password: 'password'
    });
    expect(response.status).toBe(200);
  });
});
```

### Mock Responses
```javascript
// Mock API responses
const mockResponses = {
  login: {
    status: 200,
    data: {
      token: 'mock_token',
      user: {
        id: 1,
        name: 'Test User'
      }
    }
  }
};
```

## Best Practices

### Request Handling
1. Implement retry logic for failed requests
2. Use exponential backoff
3. Handle offline scenarios
4. Validate responses
5. Log errors appropriately

### Performance
1. Implement request queuing
2. Use connection pooling
3. Compress requests/responses
4. Cache frequently accessed data
5. Implement request debouncing

### Security
1. Never store sensitive data in plain text
2. Implement proper token refresh
3. Validate all API responses
4. Handle session timeouts
5. Implement proper error handling 