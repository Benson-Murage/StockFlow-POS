# API Guide

## Authentication

Web routes use session auth. API routes use Sanctum.

## Versioning

- `/api/*` - Legacy API
- `/api/v1/*` - Current API

## Core Endpoints

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/auth/login` | Login |
| POST | `/api/auth/logout` | Logout |
| GET | `/api/v1/health` | Health check |
| GET | `/api/v1/metrics` | Metrics |

## Response Shape

```json
{
  "success": true,
  "data": {}
}
```

Errors return `success: false` with `message`.
