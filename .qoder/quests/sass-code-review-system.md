# SAS Product Code Review System Design

## Overview

The SAS Product Code Review System is an automated code review platform designed to integrate with Git repositories and provide comprehensive, real-time code analysis for SAS programming language. The system automatically triggers on pull request events, performs static code analysis, and provides immediate feedback to developers through PR comments and status checks.

### Core Value Proposition
- **Automation**: Eliminates manual code review overhead
- **Early Detection**: Catches issues before code integration
- **Consistency**: Enforces standardized coding practices
- **Efficiency**: Accelerates development workflow

### Target Users
- SAS developers and development teams
- DevOps engineers managing SAS codebases
- Technical leads enforcing code quality standards

## Technology Stack & Dependencies

### Backend Framework
- **Laravel 12.x** with Inertia.js stack
- **PHP 8.1+** runtime environment
- **Composer** for dependency management

### Frontend Framework
- **React 18.x** with TypeScript
- **Inertia.js** for seamless SPA experience
- **Tailwind CSS** for styling

### Database & Storage
- **PostgreSQL 14+** for primary data storage
- **Redis** for caching and queue management

### Infrastructure
- **Docker** containerization
- **Cloud Platform** (AWS/GCP) deployment
- **GitHub Actions** or GitLab CI for CI/CD

### External Integrations
- **GitHub API v4** (GraphQL)
- **GitLab API v4** (REST)
- **Bitbucket API 2.0** (REST)

## Architecture

### System Architecture Overview

```mermaid
graph TB
    subgraph "Client Layer"
        UI[Web Application<br/>React + Inertia.js]
    end
    
    subgraph "Application Layer"
        API[API Service<br/>Laravel Controllers]
        AUTH[Authentication<br/>Laravel Breeze]
        WEBHOOK[Webhook Handler<br/>PR Events]
    end
    
    subgraph "Processing Layer"
        QUEUE[Queue System<br/>Redis + Laravel Queue]
        WORKER[Worker Service<br/>Code Analysis Engine]
        PARSER[SAS Parser<br/>Static Analysis]
    end
    
    subgraph "Data Layer"
        DB[(PostgreSQL<br/>Primary Database)]
        CACHE[(Redis<br/>Cache & Queue)]
    end
    
    subgraph "External Services"
        GITHUB[GitHub API]
        GITLAB[GitLab API]
        BITBUCKET[Bitbucket API]
    end
    
    UI --> API
    API --> AUTH
    API --> WEBHOOK
    WEBHOOK --> QUEUE
    QUEUE --> WORKER
    WORKER --> PARSER
    WORKER --> DB
    WORKER --> GITHUB
    WORKER --> GITLAB
    WORKER --> BITBUCKET
    API --> DB
    API --> CACHE
```

### Component Architecture

#### Web Application (Frontend)
```mermaid
graph TD
    subgraph "Pages"
        DASH[Dashboard]
        REPO[Repository Management]
        CONFIG[Configuration]
        REPORTS[Review Reports]
        AUTH_PAGES[Auth Pages]
    end
    
    subgraph "Components"
        NAVBAR[Navigation Bar]
        SIDEBAR[Sidebar]
        TABLES[Data Tables]
        FORMS[Configuration Forms]
        CHARTS[Analytics Charts]
    end
    
    subgraph "Hooks & State"
        API_HOOKS[API Hooks]
        STATE[Global State]
        FORMS_STATE[Form State]
    end
    
    DASH --> NAVBAR
    DASH --> SIDEBAR
    DASH --> CHARTS
    REPO --> TABLES
    CONFIG --> FORMS
    REPORTS --> TABLES
    REPORTS --> CHARTS
    
    FORMS --> FORMS_STATE
    TABLES --> API_HOOKS
    CHARTS --> API_HOOKS
    API_HOOKS --> STATE
```

#### Backend Service Architecture
```mermaid
graph TD
    subgraph "Controllers"
        AUTH_CTRL[AuthController]
        REPO_CTRL[RepositoryController]
        WEBHOOK_CTRL[WebhookController]
        REVIEW_CTRL[ReviewController]
        CONFIG_CTRL[ConfigurationController]
    end
    
    subgraph "Services"
        GIT_SVC[GitProviderService]
        QUEUE_SVC[QueueService]
        ANALYSIS_SVC[CodeAnalysisService]
        REPORT_SVC[ReportService]
    end
    
    subgraph "Models"
        USER[User Model]
        REPO[Repository Model]
        REVIEW[Review Model]
        RULE[Rule Model]
        FINDING[Finding Model]
    end
    
    subgraph "Jobs"
        ANALYSIS_JOB[CodeAnalysisJob]
        COMMENT_JOB[PRCommentJob]
        STATUS_JOB[StatusUpdateJob]
    end
    
    WEBHOOK_CTRL --> QUEUE_SVC
    QUEUE_SVC --> ANALYSIS_JOB
    ANALYSIS_JOB --> ANALYSIS_SVC
    ANALYSIS_SVC --> GIT_SVC
    ANALYSIS_SVC --> REPORT_SVC
    
    AUTH_CTRL --> USER
    REPO_CTRL --> REPO
    REVIEW_CTRL --> REVIEW
    CONFIG_CTRL --> RULE
```

## API Endpoints Reference

### Authentication Endpoints

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| POST | `/register` | User registration | No |
| POST | `/login` | User authentication | No |
| POST | `/logout` | User logout | Yes |
| POST | `/forgot-password` | Password reset request | No |
| POST | `/reset-password` | Password reset confirmation | No |

### Repository Management

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| GET | `/api/repositories` | List connected repositories | Yes |
| POST | `/api/repositories` | Connect new repository | Yes |
| GET | `/api/repositories/{id}` | Get repository details | Yes |
| PUT | `/api/repositories/{id}` | Update repository settings | Yes |
| DELETE | `/api/repositories/{id}` | Disconnect repository | Yes |

### OAuth Integration

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| GET | `/auth/{provider}` | Initiate OAuth flow | Yes |
| GET | `/auth/{provider}/callback` | OAuth callback handler | Yes |
| DELETE | `/auth/{provider}/disconnect` | Disconnect OAuth | Yes |

### Code Review Management

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| GET | `/api/reviews` | List code reviews | Yes |
| GET | `/api/reviews/{id}` | Get review details | Yes |
| POST | `/api/reviews/{id}/retry` | Retry failed review | Yes |
| GET | `/api/reviews/{id}/report` | Download review report | Yes |

### Configuration Management

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| GET | `/api/rules` | List available rules | Yes |
| GET | `/api/repositories/{id}/config` | Get repository configuration | Yes |
| PUT | `/api/repositories/{id}/config` | Update repository configuration | Yes |

### Webhook Endpoints

| Method | Endpoint | Description | Auth Required |
|--------|----------|-------------|---------------|
| POST | `/webhooks/github` | GitHub webhook receiver | No (Signature) |
| POST | `/webhooks/gitlab` | GitLab webhook receiver | No (Token) |
| POST | `/webhooks/bitbucket` | Bitbucket webhook receiver | No (Signature) |

### Request/Response Schema

#### Repository Connection Request
```json
{
  "provider": "github",
  "repository_url": "https://github.com/user/repo",
  "branch": "main",
  "webhook_secret": "generated_secret"
}
```

#### Review Configuration Request
```json
{
  "rules": {
    "style_formatting": {
      "enabled": true,
      "severity": "warning",
      "rules": ["indentation", "naming_conventions", "commenting"]
    },
    "performance": {
      "enabled": true,
      "severity": "error",
      "rules": ["inefficient_data_steps", "unnecessary_loops"]
    },
    "security": {
      "enabled": true,
      "severity": "error",
      "rules": ["hardcoded_credentials", "sql_injection"]
    }
  },
  "thresholds": {
    "max_errors": 0,
    "max_warnings": 5,
    "block_on_failure": true
  }
}
```

#### Review Report Response
```json
{
  "id": "review_123",
  "repository_id": "repo_456",
  "pull_request_number": 42,
  "status": "completed",
  "overall_result": "failed",
  "summary": {
    "total_files": 5,
    "files_analyzed": 5,
    "total_findings": 12,
    "error_count": 2,
    "warning_count": 8,
    "info_count": 2
  },
  "findings": [
    {
      "file": "src/analysis.sas",
      "line": 45,
      "column": 12,
      "rule": "hardcoded_credentials",
      "severity": "error",
      "message": "Hardcoded password detected",
      "suggestion": "Use environment variables or secure configuration"
    }
  ],
  "created_at": "2024-01-15T10:30:00Z",
  "completed_at": "2024-01-15T10:32:15Z"
}
```

## Data Models & ORM Mapping

### Entity Relationship Diagram

```mermaid
erDiagram
    User ||--o{ Repository : owns
    User ||--o{ OAuthToken : has
    Repository ||--o{ Review : generates
    Repository ||--|| Configuration : has
    Review ||--o{ Finding : contains
    Configuration ||--o{ Rule : includes
    
    User {
        bigint id PK
        string name
        string email UK
        timestamp email_verified_at
        string password
        timestamp created_at
        timestamp updated_at
    }
    
    Repository {
        bigint id PK
        bigint user_id FK
        string provider
        string repository_url UK
        string full_name
        string default_branch
        string webhook_secret
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }
    
    OAuthToken {
        bigint id PK
        bigint user_id FK
        string provider
        string access_token
        string refresh_token
        timestamp expires_at
        timestamp created_at
        timestamp updated_at
    }
    
    Review {
        bigint id PK
        bigint repository_id FK
        integer pull_request_number
        string commit_sha
        string status
        string overall_result
        json summary
        timestamp started_at
        timestamp completed_at
        timestamp created_at
        timestamp updated_at
    }
    
    Finding {
        bigint id PK
        bigint review_id FK
        string file_path
        integer line_number
        integer column_number
        string rule_code
        string severity
        text message
        text suggestion
        timestamp created_at
    }
    
    Configuration {
        bigint id PK
        bigint repository_id FK
        json rules_config
        json thresholds
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }
    
    Rule {
        bigint id PK
        string code UK
        string name
        string category
        string default_severity
        text description
        json parameters
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }
```

### Laravel Model Definitions

#### User Model
```php
class User extends Authenticatable
{
    protected $fillable = ['name', 'email', 'password'];
    protected $hidden = ['password', 'remember_token'];
    
    public function repositories(): HasMany
    {
        return $this->hasMany(Repository::class);
    }
    
    public function oauthTokens(): HasMany
    {
        return $this->hasMany(OAuthToken::class);
    }
}
```

#### Repository Model
```php
class Repository extends Model
{
    protected $fillable = [
        'user_id', 'provider', 'repository_url', 'full_name', 
        'default_branch', 'webhook_secret', 'is_active'
    ];
    
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
    
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }
    
    public function configuration(): HasOne
    {
        return $this->hasOne(Configuration::class);
    }
}
```

#### Review Model
```php
class Review extends Model
{
    protected $fillable = [
        'repository_id', 'pull_request_number', 'commit_sha',
        'status', 'overall_result', 'summary', 'started_at', 'completed_at'
    ];
    
    protected $casts = [
        'summary' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime'
    ];
    
    public function repository(): BelongsTo
    {
        return $this->belongsTo(Repository::class);
    }
    
    public function findings(): HasMany
    {
        return $this->hasMany(Finding::class);
    }
}
```

## Business Logic Layer

### User Management Architecture

```mermaid
graph TD
    subgraph "Authentication Flow"
        REGISTER[User Registration]
        LOGIN[User Login]
        OAUTH[OAuth Integration]
        VERIFY[Email Verification]
    end
    
    subgraph "Repository Management"
        CONNECT[Connect Repository]
        CONFIGURE[Configure Rules]
        WEBHOOK[Setup Webhook]
        MONITOR[Monitor PRs]
    end
    
    subgraph "Review Process"
        TRIGGER[PR Event Trigger]
        QUEUE[Queue Analysis Job]
        ANALYZE[Perform Analysis]
        REPORT[Generate Report]
        FEEDBACK[Provide Feedback]
    end
    
    REGISTER --> VERIFY
    VERIFY --> LOGIN
    LOGIN --> OAUTH
    OAUTH --> CONNECT
    CONNECT --> CONFIGURE
    CONFIGURE --> WEBHOOK
    WEBHOOK --> MONITOR
    MONITOR --> TRIGGER
    TRIGGER --> QUEUE
    QUEUE --> ANALYZE
    ANALYZE --> REPORT
    REPORT --> FEEDBACK
```

### Code Analysis Engine Architecture

```mermaid
graph TB
    subgraph "Input Processing"
        PR_DATA[Pull Request Data]
        FILE_FETCH[Fetch Changed Files]
        DIFF_ANALYSIS[Analyze Differences]
    end
    
    subgraph "SAS Parser Engine"
        LEXER[SAS Lexical Analyzer]
        PARSER[Syntax Parser]
        AST[Abstract Syntax Tree]
    end
    
    subgraph "Rule Engine"
        RULE_LOADER[Load Configuration]
        RULE_MATCHER[Pattern Matching]
        SEVERITY_CALC[Severity Calculation]
    end
    
    subgraph "Report Generation"
        FINDING_AGGREGATOR[Aggregate Findings]
        REPORT_BUILDER[Build Report]
        PR_COMMENTER[Post PR Comments]
        STATUS_UPDATER[Update PR Status]
    end
    
    PR_DATA --> FILE_FETCH
    FILE_FETCH --> DIFF_ANALYSIS
    DIFF_ANALYSIS --> LEXER
    LEXER --> PARSER
    PARSER --> AST
    AST --> RULE_LOADER
    RULE_LOADER --> RULE_MATCHER
    RULE_MATCHER --> SEVERITY_CALC
    SEVERITY_CALC --> FINDING_AGGREGATOR
    FINDING_AGGREGATOR --> REPORT_BUILDER
    REPORT_BUILDER --> PR_COMMENTER
    REPORT_BUILDER --> STATUS_UPDATER
```

### SAS Code Analysis Categories

#### Style & Formatting Rules
| Rule Code | Description | Severity | Example |
|-----------|-------------|----------|---------|
| `SF001` | Inconsistent indentation | Warning | Mixed tabs/spaces |
| `SF002` | Variable naming convention | Warning | CamelCase vs snake_case |
| `SF003` | Missing comments for complex logic | Info | Uncommented macro definitions |
| `SF004` | Line length exceeds limit | Warning | Lines > 120 characters |
| `SF005` | Trailing whitespace | Info | Spaces at line end |

#### Performance Rules
| Rule Code | Description | Severity | Example |
|-----------|-------------|----------|---------|
| `PF001` | Inefficient DATA step operation | Warning | Unnecessary BY statement |
| `PF002` | Redundant PROC statements | Warning | Multiple PROC SORT on same data |
| `PF003` | Missing INDEX usage | Info | Large dataset without indices |
| `PF004` | Inefficient WHERE clause | Warning | Non-optimized filtering |
| `PF005` | Memory inefficient operations | Error | Large dataset in memory |

#### Security Rules
| Rule Code | Description | Severity | Example |
|-----------|-------------|----------|---------|
| `SC001` | Hardcoded credentials | Error | Password in source code |
| `SC002` | SQL injection vulnerability | Error | Dynamic SQL without validation |
| `SC003` | Sensitive data exposure | Warning | Personal data in logs |
| `SC004` | Insecure file permissions | Warning | World-readable data files |
| `SC005` | Unencrypted data transmission | Error | Plain text data transfer |

#### Best Practices Rules
| Rule Code | Description | Severity | Example |
|-----------|-------------|----------|---------|
| `BP001` | Missing macro parameter validation | Warning | No parameter checks |
| `BP002` | Improper dataset cleanup | Warning | Temporary datasets not deleted |
| `BP003` | Missing error handling | Warning | No error checking |
| `BP004` | Overly complex nested logic | Warning | Deep nesting levels |
| `BP005` | Missing documentation | Info | Undocumented macros |

### Workflow Automation Architecture

```mermaid
sequenceDiagram
    participant Dev as Developer
    participant Git as Git Provider
    participant API as API Service
    participant Queue as Queue System
    participant Worker as Worker Service
    participant Parser as SAS Parser
    participant Report as Report Service
    
    Dev->>Git: Create Pull Request
    Git->>API: Send Webhook Event
    API->>API: Validate & Authenticate
    API->>Queue: Queue Analysis Job
    Queue->>Worker: Dispatch Job
    Worker->>Git: Fetch PR Files
    Worker->>Parser: Analyze SAS Code
    Parser->>Parser: Apply Rules
    Parser->>Worker: Return Findings
    Worker->>Report: Generate Report
    Report->>Git: Post PR Comments
    Report->>Git: Update Status Check
    Report->>API: Store Results
    API->>Dev: Notify (optional)
```

## Middleware & Interceptors

### Request Processing Pipeline

```mermaid
graph LR
    subgraph "Incoming Request"
        REQ[HTTP Request]
    end
    
    subgraph "Laravel Middleware Stack"
        CORS[CORS Handler]
        THROTTLE[Rate Limiting]
        AUTH[Authentication]
        CSRF[CSRF Protection]
        WEBHOOK_AUTH[Webhook Authentication]
        LOG[Request Logging]
    end
    
    subgraph "Application Layer"
        CONTROLLER[Controller Action]
        SERVICE[Business Logic]
        RESPONSE[HTTP Response]
    end
    
    REQ --> CORS
    CORS --> THROTTLE
    THROTTLE --> AUTH
    AUTH --> CSRF
    CSRF --> WEBHOOK_AUTH
    WEBHOOK_AUTH --> LOG
    LOG --> CONTROLLER
    CONTROLLER --> SERVICE
    SERVICE --> RESPONSE
```

### Security Middleware Configuration

#### Authentication Middleware
- **Purpose**: Validate user sessions and API tokens
- **Implementation**: Laravel Sanctum for SPA authentication
- **Routes**: All `/api/*` routes except webhooks

#### Rate Limiting Middleware
- **API Calls**: 100 requests per minute per user
- **Webhook Endpoints**: 1000 requests per minute per IP
- **OAuth Endpoints**: 10 requests per minute per IP

#### Webhook Authentication Middleware
- **GitHub**: HMAC-SHA256 signature validation
- **GitLab**: Secret token validation
- **Bitbucket**: IP whitelist + signature validation

#### CORS Configuration
```php
'paths' => ['api/*', 'auth/*', 'webhooks/*'],
'allowed_methods' => ['GET', 'POST', 'PUT', 'DELETE'],
'allowed_origins' => [env('FRONTEND_URL', 'http://localhost:3000')],
'allowed_headers' => ['Content-Type', 'Authorization', 'X-Requested-With'],
'supports_credentials' => true,
```

### Queue Job Processing

#### Job Types and Priorities

| Job Class | Priority | Queue | Timeout | Retries |
|-----------|----------|-------|---------|---------|
| `CodeAnalysisJob` | High | `analysis` | 300s | 3 |
| `PRCommentJob` | Medium | `notifications` | 60s | 5 |
| `StatusUpdateJob` | High | `status` | 30s | 3 |
| `WebhookProcessJob` | High | `webhooks` | 120s | 2 |
| `ReportGenerationJob` | Low | `reports` | 600s | 1 |

#### Error Handling and Retry Logic
```php
class CodeAnalysisJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    
    public $tries = 3;
    public $timeout = 300;
    public $backoff = [30, 60, 120]; // Exponential backoff
    
    public function handle(): void
    {
        try {
            // Analysis logic
        } catch (TemporaryException $e) {
            $this->release(60); // Retry in 60 seconds
        } catch (PermanentException $e) {
            $this->fail($e); // Mark as failed
        }
    }
    
    public function failed(Throwable $exception): void
    {
        // Log failure and notify administrators
        Log::error('Code analysis job failed', [
            'review_id' => $this->reviewId,
            'exception' => $exception->getMessage()
        ]);
    }
}
```

## Testing Strategy

### Unit Testing Architecture

```mermaid
graph TD
    subgraph "Backend Tests"
        UNIT_PHP[PHP Unit Tests<br/>PHPUnit]
        FEATURE_PHP[Feature Tests<br/>Laravel Testing]
        API_TEST[API Tests<br/>Pest/PHPUnit]
    end
    
    subgraph "Frontend Tests"
        COMPONENT[Component Tests<br/>Jest + Testing Library]
        INTEGRATION[Integration Tests<br/>React Testing Library]
        E2E[End-to-End Tests<br/>Cypress/Playwright]
    end
    
    subgraph "SAS Parser Tests"
        PARSER_UNIT[Parser Unit Tests]
        RULE_ENGINE[Rule Engine Tests]
        SAMPLE_CODE[SAS Code Samples]
    end
    
    subgraph "Infrastructure Tests"
        DOCKER_TEST[Container Tests]
        API_CONTRACT[API Contract Tests]
        WEBHOOK_TEST[Webhook Integration Tests]
    end
    
    UNIT_PHP --> FEATURE_PHP
    FEATURE_PHP --> API_TEST
    COMPONENT --> INTEGRATION
    INTEGRATION --> E2E
    PARSER_UNIT --> RULE_ENGINE
    RULE_ENGINE --> SAMPLE_CODE
```

### Test Categories and Coverage

#### Backend Testing Strategy

**Unit Tests (Target: 90% coverage)**
- Model relationships and business logic
- Service class methods
- Utility functions and helpers
- Rule engine components

**Feature Tests**
- Authentication flows
- Repository management workflows
- Webhook processing
- Queue job execution

**API Tests**
- Endpoint functionality
- Request/response validation
- Error handling
- Rate limiting behavior

#### Frontend Testing Strategy

**Component Tests**
- Individual React component rendering
- User interaction handling
- Props and state management
- Form validation logic

**Integration Tests**
- Page-level functionality
- API integration with backend
- Navigation and routing
- State management across components

**End-to-End Tests**
- Complete user workflows
- Cross-browser compatibility
- Performance testing
- Accessibility compliance

#### SAS Parser Testing

**Parser Unit Tests**
```php
class SasParserTest extends TestCase
{
    public function test_parses_data_step_correctly()
    {
        $sasCode = 'data work.test; set input.source; run;';
        $parser = new SasParser();
        $ast = $parser->parse($sasCode);
        
        $this->assertInstanceOf(DataStepNode::class, $ast->getFirstNode());
        $this->assertEquals('work.test', $ast->getFirstNode()->getOutputDataset());
    }
    
    public function test_detects_hardcoded_password()
    {
        $sasCode = 'proc sql; connect to database (password="secret123"); quit;';
        $analyzer = new SecurityAnalyzer();
        $findings = $analyzer->analyze($sasCode);
        
        $this->assertCount(1, $findings);
        $this->assertEquals('SC001', $findings[0]->getRuleCode());
    }
}
```

**Test Data Samples**
- Valid SAS code examples for each syntax element
- Invalid code samples for error handling
- Security vulnerability samples
- Performance anti-pattern examples
- Edge cases and complex scenarios

### Continuous Integration Pipeline

```yaml
# .github/workflows/test.yml
name: Test Suite
on: [push, pull_request]

jobs:
  backend-tests:
    runs-on: ubuntu-latest
    services:
      postgres:
        image: postgres:14
        env:
          POSTGRES_PASSWORD: password
        options: >-
          --health-cmd pg_isready
          --health-interval 10s
          --health-timeout 5s
          --health-retries 5
      redis:
        image: redis:7
        options: >-
          --health-cmd "redis-cli ping"
          --health-interval 10s
          --health-timeout 5s
          --health-retries 5
    
    steps:
      - uses: actions/checkout@v3
      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.1'
          extensions: pdo, pdo_pgsql, redis
      - name: Install dependencies
        run: composer install
      - name: Run tests
        run: php artisan test --coverage
  
  frontend-tests:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v3
      - name: Setup Node.js
        uses: actions/setup-node@v3
        with:
          node-version: '18'
      - name: Install dependencies
        run: npm ci
      - name: Run tests
        run: npm run test:coverage
      - name: Run E2E tests
        run: npm run test:e2e
```

This comprehensive design document provides a detailed blueprint for implementing the SAS Product Code Review System with Laravel, React, and modern development practices. The system architecture ensures scalability, maintainability, and robust code analysis capabilities specifically tailored for SAS programming language.