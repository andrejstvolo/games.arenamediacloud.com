# Advertising API Documentation

## Overview
This document outlines the API endpoints for the advertising system, which allows advertisers to manage their campaigns, place bids on ad spaces, and track performance metrics.

## Authentication
All API endpoints require authentication using Bearer token. Include the token in the Authorization header:
```
Authorization: Bearer <your_token>
```

## Endpoints

### Advertisers

#### Create Advertiser
```http
POST /api/advertisers
```

Request body:
```json
{
    "name": "string",
    "email": "string",
    "phone": "string (optional)",
    "company_name": "string (optional)",
    "description": "string (optional)",
    "website": "string (optional)",
    "logo_url": "string (optional)",
    "balance": "numeric",
    "settings": "object (optional)"
}
```

Response (201):
```json
{
    "message": "Advertiser created successfully",
    "data": {
        "id": "integer",
        "name": "string",
        "email": "string",
        "phone": "string",
        "company_name": "string",
        "description": "string",
        "website": "string",
        "logo_url": "string",
        "balance": "numeric",
        "is_active": "boolean",
        "settings": "object",
        "created_at": "datetime",
        "updated_at": "datetime"
    }
}
```

#### Get Advertiser Details
```http
GET /api/advertisers/{id}
```

Response (200):
```json
{
    "data": {
        "id": "integer",
        "name": "string",
        "email": "string",
        "phone": "string",
        "company_name": "string",
        "description": "string",
        "website": "string",
        "logo_url": "string",
        "balance": "numeric",
        "is_active": "boolean",
        "settings": "object",
        "campaigns": [
            {
                "id": "integer",
                "name": "string",
                "description": "string",
                "budget": "numeric",
                "daily_budget": "numeric",
                "start_date": "datetime",
                "end_date": "datetime",
                "status": "string",
                "targeting": "object",
                "creative_assets": "object",
                "performance_metrics": "object"
            }
        ],
        "created_at": "datetime",
        "updated_at": "datetime"
    }
}
```

### Campaigns

#### Create Campaign
```http
POST /api/campaigns
```

Request body:
```json
{
    "advertiser_id": "integer",
    "name": "string",
    "description": "string (optional)",
    "budget": "numeric",
    "daily_budget": "numeric (optional)",
    "start_date": "datetime",
    "end_date": "datetime (optional)",
    "status": "string (draft|active|paused|completed|cancelled)",
    "targeting": "object (optional)",
    "creative_assets": "object (optional)"
}
```

Response (201):
```json
{
    "message": "Campaign created successfully",
    "data": {
        "id": "integer",
        "advertiser_id": "integer",
        "name": "string",
        "description": "string",
        "budget": "numeric",
        "daily_budget": "numeric",
        "start_date": "datetime",
        "end_date": "datetime",
        "status": "string",
        "targeting": "object",
        "creative_assets": "object",
        "performance_metrics": "object",
        "created_at": "datetime",
        "updated_at": "datetime"
    }
}
```

#### Get Campaign Details
```http
GET /api/campaigns/{id}
```

Response (200):
```json
{
    "data": {
        "id": "integer",
        "advertiser_id": "integer",
        "name": "string",
        "description": "string",
        "budget": "numeric",
        "daily_budget": "numeric",
        "start_date": "datetime",
        "end_date": "datetime",
        "status": "string",
        "targeting": "object",
        "creative_assets": "object",
        "performance_metrics": "object",
        "advertiser": {
            "id": "integer",
            "name": "string",
            "email": "string"
        },
        "placements": [
            {
                "id": "integer",
                "ad_space_id": "integer",
                "game_id": "integer",
                "bid_amount": "numeric",
                "status": "string",
                "scheduled_time": "datetime",
                "start_time": "datetime",
                "end_time": "datetime",
                "performance_metrics": "object",
                "targeting_criteria": "object"
            }
        ],
        "created_at": "datetime",
        "updated_at": "datetime"
    }
}
```

### Ad Placements

#### Place Bid
```http
POST /api/placements
```

Request body:
```json
{
    "ad_campaign_id": "integer",
    "ad_space_id": "integer",
    "game_id": "integer (optional)",
    "bid_amount": "numeric",
    "scheduled_time": "datetime",
    "targeting_criteria": "object (optional)"
}
```

Response (201):
```json
{
    "message": "Bid placed successfully",
    "data": {
        "id": "integer",
        "ad_campaign_id": "integer",
        "ad_space_id": "integer",
        "game_id": "integer",
        "bid_amount": "numeric",
        "status": "string",
        "scheduled_time": "datetime",
        "start_time": "datetime",
        "end_time": "datetime",
        "performance_metrics": "object",
        "targeting_criteria": "object",
        "created_at": "datetime",
        "updated_at": "datetime"
    }
}
```

#### Update Placement Status
```http
PATCH /api/placements/{id}/status
```

Request body:
```json
{
    "status": "string (pending|approved|rejected|active|completed)"
}
```

Response (200):
```json
{
    "message": "Placement status updated successfully",
    "data": {
        "id": "integer",
        "ad_campaign_id": "integer",
        "ad_space_id": "integer",
        "game_id": "integer",
        "bid_amount": "numeric",
        "status": "string",
        "scheduled_time": "datetime",
        "start_time": "datetime",
        "end_time": "datetime",
        "performance_metrics": "object",
        "targeting_criteria": "object",
        "created_at": "datetime",
        "updated_at": "datetime"
    }
}
```

#### Get Placement Details
```http
GET /api/placements/{id}
```

Response (200):
```json
{
    "data": {
        "id": "integer",
        "ad_campaign_id": "integer",
        "ad_space_id": "integer",
        "game_id": "integer",
        "bid_amount": "numeric",
        "status": "string",
        "scheduled_time": "datetime",
        "start_time": "datetime",
        "end_time": "datetime",
        "performance_metrics": "object",
        "targeting_criteria": "object",
        "campaign": {
            "id": "integer",
            "name": "string",
            "advertiser_id": "integer"
        },
        "space": {
            "id": "integer",
            "name": "string",
            "type": "string",
            "base_price": "numeric",
            "min_bid": "numeric",
            "max_bid": "numeric",
            "duration": "integer"
        },
        "game": {
            "id": "integer",
            "name": "string",
            "start_time": "datetime"
        },
        "created_at": "datetime",
        "updated_at": "datetime"
    }
}
```

### Ad Spaces

#### Get Available Spaces
```http
GET /api/games/{id}/spaces
```

Response (200):
```json
{
    "data": [
        {
            "id": "integer",
            "name": "string",
            "type": "string",
            "description": "string",
            "base_price": "numeric",
            "min_bid": "numeric",
            "max_bid": "numeric",
            "duration": "integer",
            "specifications": "object",
            "targeting_options": "object"
        }
    ]
}
```

### Campaign Metrics

#### Get Campaign Performance Metrics
```http
GET /api/campaigns/{id}/metrics
```

Query parameters:
- `start_date`: Date (required)
- `end_date`: Date (required)

Response (200):
```json
{
    "data": {
        "total_impressions": "integer",
        "total_clicks": "integer",
        "total_cost": "numeric",
        "average_ctr": "numeric",
        "average_cpc": "numeric",
        "daily_metrics": {
            "YYYY-MM-DD": {
                "impressions": "integer",
                "clicks": "integer",
                "cost": "numeric"
            }
        }
    }
}
```

## Ad Space Targeting

### Update Targeting for Ad Space
```http
PUT /api/ad-spaces/{adSpace}/targeting
Authorization: Bearer {token}
Content-Type: application/json

{
    "audience_demographics": {
        "age_range": ["18-24", "25-34"],
        "gender": ["male", "female"],
        "location": ["US", "CA"]
    },
    "audience_interests": ["gaming", "technology", "sports"],
    "device_targeting": {
        "device_types": ["mobile", "desktop"],
        "browsers": ["chrome", "firefox"],
        "os": ["windows", "ios"]
    },
    "time_targeting": {
        "days": ["monday", "tuesday", "wednesday"],
        "time_slots": ["morning", "evening"]
    },
    "location_targeting": {
        "countries": ["US", "CA"],
        "regions": ["CA", "NY"],
        "cities": ["San Francisco", "New York"]
    },
    "behavioral_targeting": ["frequent_gamer", "high_spender"],
    "custom_criteria": [
        {
            "field": "user_level",
            "operator": "greater_than",
            "value": 10
        }
    ],
    "is_active": true
}
```

### Get Targeting for Ad Space
```http
GET /api/ad-spaces/{adSpace}/targeting
Authorization: Bearer {token}
```

### Check User Match for Ad Space
```http
POST /api/ad-spaces/{adSpace}/targeting/match
Authorization: Bearer {token}
Content-Type: application/json

{
    "user_data": {
        "age": 25,
        "gender": "male",
        "location": {
            "country": "US",
            "region": "CA",
            "city": "San Francisco"
        },
        "interests": ["gaming", "technology"],
        "device": {
            "type": "mobile",
            "browser": "chrome",
            "os": "ios"
        },
        "behaviors": ["frequent_gamer"]
    }
}
```

### Get Matching Ad Spaces for User
```http
POST /api/ad-spaces/targeting/matching
Authorization: Bearer {token}
Content-Type: application/json

{
    "user_data": {
        "age": 25,
        "gender": "male",
        "location": {
            "country": "US",
            "region": "CA",
            "city": "San Francisco"
        },
        "interests": ["gaming", "technology"],
        "device": {
            "type": "mobile",
            "browser": "chrome",
            "os": "ios"
        },
        "behaviors": ["frequent_gamer"]
    },
    "limit": 10
}
```

## Error Responses

### Validation Error (422)
```json
{
    "errors": {
        "field_name": [
            "error message"
        ]
    }
}
```

### Server Error (500)
```json
{
    "message": "Error message",
    "error": "Detailed error message"
}
```

## Rate Limiting
API requests are limited to 60 requests per minute per user. The following headers are included in the response:
- `X-RateLimit-Limit`: Maximum number of requests per minute
- `X-RateLimit-Remaining`: Number of requests remaining in the current window
- `X-RateLimit-Reset`: Time when the rate limit window resets 