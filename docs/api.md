# SAS Code Review System - API Documentation

## Authentication
All API endpoints require authentication via Laravel Sanctum tokens.

### Obtain API Token
```bash
POST /api/v1/tokens
Authorization: Bearer {access_token}
```

### Use API Token
```bash
Authorization: Bearer {api_token}
```

## Endpoints

### Repositories

#### List Repositories
```http
GET /api/v1/repositories
```

**Parameters:**
- `provider` (string): Filter by provider (github, gitlab, bitbucket)
- `active` (boolean): Filter by active status
- `search` (string): Search by repository name
- `sort_by` (string): Sort field (default: created_at)
- `sort_order` (string): Sort order (asc/desc)
- `per_page` (integer): Items per page (default: 15)

**Response:**
```json
[
  {
    "id": 1,
    "user_id": 1,
    "provider": "github",
    "repository_url": "https://github.com/user/repo",
    "full_name": "user/repo",
    "webhook_secret": "secret123",
    "is_active": true,
    "created_at": "2023-01-01T00:00:00.000000Z",
    "updated_at": "2023-01-01T00:00:00.000000Z"
  }
]
```

#### Create Repository
```http
POST /api/v1/repositories
```

**Body:**
```json
{
  "provider": "github",
  "repository_url": "https://github.com/user/repo",
  "full_name": "user/repo"
}
```

#### Get Repository
```http
GET /api/v1/repositories/{id}
```

#### Update Repository
```http
PUT /api/v1/repositories/{id}
```

**Body:**
```json
{
  "is_active": false
}
```

#### Delete Repository
```http
DELETE /api/v1/repositories/{id}
```

#### Toggle Repository Status
```http
PATCH /api/v1/repositories/{id}/toggle
```

#### Get Repository Configuration
```http
GET /api/v1/repositories/{id}/configuration
```

#### Update Repository Configuration
```http
PUT /api/v1/repositories/{id}/configuration
```

**Body:**
```json
{
  "rule_settings": {
    "SAS001": {
      "enabled": true,
      "severity": "error"
    }
  },
  "global_settings": {
    "max_errors": 5,
    "max_warnings": 10
  }
}
```

#### Reset Repository Configuration
```http
POST /api/v1/repositories/{id}/configuration/reset
```

### Reviews

#### List Repository Reviews
```http
GET /api/v1/repositories/{id}/reviews
```

**Parameters:**
- `status` (string): Filter by status
- `result` (string): Filter by result
- `from_date` (date): Filter from date
- `to_date` (date): Filter to date
- `sort_by` (string): Sort field
- `sort_order` (string): Sort order
- `per_page` (integer): Items per page

#### Get Review
```http
GET /api/v1/repositories/{repository_id}/reviews/{review_id}
```

#### Retry Failed Review
```http
POST /api/v1/repositories/{repository_id}/reviews/{review_id}/retry
```

#### Download Review Report
```http
GET /api/v1/repositories/{repository_id}/reviews/{review_id}/download/{format}
```

**Formats:** json, html, pdf

#### List All Reviews
```http
GET /api/v1/reviews
```

#### Get Recent Reviews
```http
GET /api/v1/reviews/recent
```

**Parameters:**
- `limit` (integer): Number of reviews (default: 10)

#### Get Global Statistics
```http
GET /api/v1/reviews/statistics
```

**Parameters:**
- `time_range` (string): Time range (7d, 30d, 90d, 1y)

### Rules

#### List Rules
```http
GET /api/v1/rules
```

**Parameters:**
- `category` (string): Filter by category
- `severity` (string): Filter by severity
- `enabled` (boolean): Filter by enabled status
- `search` (string): Search term
- `sort_by` (string): Sort field
- `sort_order` (string): Sort order
- `per_page` (integer): Items per page

#### Get Rule
```http
GET /api/v1/rules/{id}
```

#### Get Rule Categories
```http
GET /api/v1/rules/categories
```

#### Search Rules
```http
GET /api/v1/rules/search
```

**Parameters:**
- `q` (string): Search query
- `categories` (array): Filter by categories
- `severities` (array): Filter by severities
- `enabled_only` (boolean): Show only enabled rules

### Analytics

#### Get Repository Analytics
```http
GET /api/v1/repositories/{id}/analytics
```

**Parameters:**
- `time_range` (string): Time range (7d, 30d, 90d, 1y)

#### Get Trend Data
```http
GET /api/v1/repositories/{id}/analytics/trends
```

#### Get Violations Data
```http
GET /api/v1/repositories/{id}/analytics/violations
```

#### Get File Hotspots
```http
GET /api/v1/repositories/{id}/analytics/hotspots
```

### Dashboard

#### Get Dashboard Data
```http
GET /api/v1/dashboard
```

## Webhooks

### GitHub Webhook
```http
POST /webhooks/github
```

### GitLab Webhook
```http
POST /webhooks/gitlab
```

### Bitbucket Webhook
```http
POST /webhooks/bitbucket
```

## Error Responses

### 401 Unauthorized
```json
{
  "message": "Unauthenticated."
}
```

### 403 Forbidden
```json
{
  "message": "This action is unauthorized."
}
```

### 404 Not Found
```json
{
  "message": "The selected resource was not found."
}
```

### 422 Validation Error
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "field_name": [
      "Error message"
    ]
  }
}
```

### 500 Server Error
```json
{
  "message": "Server Error"
}
```