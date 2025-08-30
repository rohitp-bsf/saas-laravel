# SAS Code Review System - Architecture Overview

## System Components

### 1. Web Application (Laravel + React)
- **Framework**: Laravel 12.x with Inertia.js and React/TypeScript
- **Frontend**: Responsive React components with Tailwind CSS
- **Authentication**: Laravel Breeze with OAuth integration
- **API**: RESTful API endpoints for external integrations

### 2. Database Layer
- **Primary Database**: PostgreSQL 16
- **Caching**: Redis 7 for sessions and caching
- **Queue System**: Redis-based queue processing

### 3. Code Analysis Engine
- **Language Support**: SAS programming language
- **Parser**: Custom SAS parser for AST generation
- **Rule Engine**: Extensible rule-based analysis system
- **Categories**: Style, Performance, Security, Best Practices

### 4. Git Integration
- **Providers**: GitHub, GitLab, Bitbucket
- **Webhooks**: Real-time PR event handling
- **OAuth**: Secure authentication with Git providers
- **API**: Direct repository and file access

### 5. Background Processing
- **Queue Workers**: Redis-backed job processing
- **Job Types**: Code review analysis, report generation
- **Scalability**: Multiple worker processes

### 6. Reporting and Feedback
- **Formats**: HTML, JSON, PDF reports
- **PR Integration**: Automated comments and status updates
- **Analytics**: Repository and team metrics

## Docker Architecture

### Services
1. **app**: Main application (PHP-FPM + Nginx)
2. **postgres**: PostgreSQL database
3. **redis**: Redis cache and queue
4. **nginx-proxy**: Optional reverse proxy with SSL
5. **letsencrypt**: Optional SSL certificate management

### Data Persistence
- **PostgreSQL Data**: Persistent volume for database
- **Redis Data**: Persistent volume for cache/queue
- **Application Storage**: Persistent volume for logs and uploads

## Data Flow

### 1. Repository Connection
```
User → OAuth → Git Provider → Webhook Setup → Repository Registration
```

### 2. Code Review Process
```
PR Event → Webhook → Queue Job → SAS Parser → Rule Engine → 
Findings → Report Generation → PR Feedback → Status Update
```

### 3. User Interaction
```
Dashboard → Repository Management → Review Analysis → 
Configuration → Reports → Analytics
```

## Security Features

### Authentication
- OAuth 2.0 integration with Git providers
- Secure session management with Redis
- CSRF protection for all forms

### Data Protection
- Encrypted database connections
- Secure storage of OAuth tokens
- Input validation and sanitization

### API Security
- Sanctum-based API authentication
- Rate limiting for API endpoints
- Secure webhook validation

## Scalability

### Horizontal Scaling
- Multiple queue workers for concurrent processing
- Load balancing with reverse proxy
- Database connection pooling

### Performance Optimization
- OPcache for PHP performance
- Redis caching for frequent operations
- Database indexing for fast queries
- Asset compression and caching

## Monitoring

### Health Checks
- Application health endpoint (`/health`)
- Database connectivity monitoring
- Queue processing status

### Logging
- Structured application logs
- Database query logging
- Queue worker activity tracking

### Metrics
- Review processing time
- Finding distribution by type
- Repository activity statistics