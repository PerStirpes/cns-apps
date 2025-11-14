# Architecture Documentation

## Overview

CNS Apps is built as a modern, high-performance web application using Laravel 11 with Laravel Octane for in-memory application serving. The architecture is designed for scalability, maintainability, and performance.

## System Architecture

```
┌─────────────────┐
│   Load Balancer │
└────────┬────────┘
         │
┌────────┴────────┐
│   Caddy Server  │  (Reverse Proxy + HTTPS)
└────────┬────────┘
         │
┌────────┴────────────────────────────────┐
│        Laravel Octane (Swoole)          │
│  ┌──────────────────────────────────┐  │
│  │      Application Workers         │  │
│  │  • Request Handling              │  │
│  │  • Business Logic                │  │
│  │  • API Responses                 │  │
│  └──────────────────────────────────┘  │
└─────────────────┬───────────────────────┘
                  │
    ┌─────────────┼─────────────┐
    │             │             │
┌───┴────┐   ┌───┴──────┐  ┌──┴────┐
│PostgreSQL│  │ MongoDB  │  │ Redis │
└──────────┘  └──────────┘  └───────┘
```

## Technology Stack

### Core Framework
- **Laravel 11**: PHP framework providing MVC architecture, ORM, routing, and more
- **PHP 8.3**: Modern PHP version with performance improvements and type safety
- **Laravel Octane (Swoole)**: Application server keeping the application in memory for faster responses

### Frontend
- **Livewire 3**: Full-stack framework for building reactive UIs without leaving PHP
- **Filament 3**: Admin panel and form builder for rapid development
- **Tailwind CSS**: Utility-first CSS framework (via Livewire/Filament)

### Databases
- **PostgreSQL 16**: Primary relational database for structured data
- **MongoDB 7**: Document database for flexible, unstructured data storage
- **Redis 7**: In-memory data store for caching, sessions, and queues

### Infrastructure
- **Caddy 2**: Modern web server with automatic HTTPS and reverse proxy capabilities
- **Docker**: Containerization for consistent development and production environments
- **Docker Compose**: Multi-container orchestration

## Application Layers

### 1. Presentation Layer

**Web Interface**:
- Livewire components for reactive UIs
- Filament admin panel at `/admin`
- Blade templates for server-side rendering

**API Layer**:
- RESTful API endpoints in `routes/api.php`
- JSON responses
- Health check endpoints
- No authentication (POC)

### 2. Application Layer

**Controllers**:
- Handle HTTP requests
- Validate input
- Return responses
- Located in `app/Http/Controllers/`

**Livewire Components**:
- Reactive components
- Server-side state management
- Located in `app/Livewire/`

**Filament Resources**:
- Admin panel CRUD operations
- Form builders
- Located in `app/Filament/Resources/`

### 3. Business Logic Layer

**Services** (Future):
- Business logic encapsulation
- Reusable across controllers
- Located in `app/Services/`

**Jobs**:
- Async/queued tasks
- Background processing
- Located in `app/Jobs/`

**Commands**:
- Console commands
- Scheduled tasks
- Located in `app/Console/Commands/`

### 4. Data Layer

**Models**:
- Eloquent ORM for PostgreSQL
- MongoDB models via laravel-mongodb
- Located in `app/Models/`

**Repositories** (Future):
- Data access abstraction
- Query optimization
- Located in `app/Repositories/`

**Migrations**:
- Database schema versioning
- Located in `database/migrations/`

## Key Design Decisions

### 1. Laravel Octane with Swoole

**Why Octane?**
- Keeps application in memory between requests
- Significantly faster response times
- Handles more concurrent requests
- Better resource utilization

**Trade-offs**:
- Need to be careful with global state
- Memory leaks are more impactful
- Requires understanding of worker lifecycle

### 2. Multi-Database Strategy

**PostgreSQL for Structured Data**:
- User accounts
- Relational data
- ACID compliance required
- Complex queries

**MongoDB for Flexible Data**:
- Logs and events
- Configuration data
- Rapidly changing schemas
- Document-oriented data

### 3. Redis for Everything Ephemeral

**Use Cases**:
- Session storage (fast, distributed)
- Cache layer (reduce database load)
- Queue system (async jobs)
- Rate limiting
- Real-time features (future)

### 4. Caddy as Reverse Proxy

**Why Caddy over Nginx?**
- Automatic HTTPS with Let's Encrypt
- Simpler configuration
- Built-in HTTP/2 and HTTP/3
- Modern architecture
- Easy migration path to FrankenPHP

### 5. Docker-Based Development

**Benefits**:
- Consistent environments
- Easy onboarding
- Production parity
- Isolated dependencies
- Easy scaling

## Performance Considerations

### Application Server
- **Octane Workers**: Auto-scaled based on CPU cores
- **Max Requests**: Workers restart after 500 requests to prevent memory leaks
- **Task Workers**: Separate workers for long-running tasks

### Database Optimization
- **Connection Pooling**: Via PostgreSQL and MongoDB drivers
- **Query Optimization**: Eager loading, indexes
- **Read/Write Splitting**: (Future) Separate read replicas

### Caching Strategy
- **Application Cache**: Redis-backed
- **Query Cache**: Laravel query result caching
- **Response Cache**: Full page caching for static content (future)
- **Asset Cache**: CDN for static assets (future)

### Queue System
- **Redis-backed queues**: Fast, reliable
- **Multiple workers**: Parallel processing
- **Job retries**: Automatic retry on failure
- **Priority queues**: (Future) Critical vs normal jobs

## Security Architecture

### Current Implementation
- HTTPS via Caddy (automatic Let's Encrypt)
- Environment-based configuration
- No sensitive data in version control
- Database credentials in environment variables

### Future Enhancements
- API authentication (Sanctum or JWT)
- Rate limiting on API endpoints
- CSRF protection for web routes
- Input validation and sanitization
- SQL injection prevention (via ORM)
- XSS protection (via Blade)
- Security headers via Caddy

## Scalability Considerations

### Horizontal Scaling
- **Application Servers**: Multiple Octane instances behind load balancer
- **Queue Workers**: Scale workers independently
- **Scheduler**: Run on single instance with locking

### Vertical Scaling
- **Octane Workers**: Increase per instance
- **Database Resources**: Increase RAM/CPU
- **Redis Resources**: Increase memory

### Database Scaling
- **PostgreSQL**: Read replicas, partitioning
- **MongoDB**: Sharding, replica sets
- **Redis**: Cluster mode, Sentinel

## Monitoring and Observability

### Current
- Application logs (Laravel logging)
- Docker container logs
- Health check endpoint (`/api/health`)

### Future
- Application Performance Monitoring (APM)
- Error tracking (Sentry, Bugsnag)
- Log aggregation (ELK stack, Loki)
- Metrics collection (Prometheus)
- Distributed tracing
- Real-time dashboards

## Migration Path: Octane + Caddy → FrankenPHP

### Current Architecture
```
[Caddy Container] → [Octane Container] → [PHP Workers]
```

### FrankenPHP Architecture
```
[FrankenPHP Container (Caddy + PHP in one)] → [PHP Workers]
```

### Benefits of Migration
1. **Simplified Stack**: One process instead of two
2. **Better Performance**: Direct integration
3. **Lower Memory**: Reduced overhead
4. **Easier Management**: Fewer containers

### Migration Steps
1. Update Dockerfile to use FrankenPHP base image
2. Combine Caddyfile and Octane configuration
3. Test thoroughly
4. Deploy with zero downtime
5. Monitor performance improvements

## Development Workflow

### Local Development
1. Clone repository
2. `docker-compose up`
3. Access application at http://localhost
4. Make changes
5. Changes reload automatically (Octane watch mode)

### Testing
1. Write tests in `tests/`
2. Run `php artisan test`
3. Run specific tests or suites
4. CI/CD runs tests automatically

### Deployment
1. Push to main branch
2. CI/CD builds Docker images
3. Run migrations
4. Deploy to production
5. Health checks verify deployment
6. Rollback if needed

## Future Enhancements

### Short Term
- User authentication
- API versioning
- Enhanced error handling
- Automated testing suite
- CI/CD pipeline

### Medium Term
- Real-time features with Laravel Echo
- Advanced caching strategies
- Database read replicas
- CDN integration
- Enhanced monitoring

### Long Term
- Microservices architecture (if needed)
- Event-driven architecture
- GraphQL API
- FrankenPHP migration
- Kubernetes deployment

## Conclusion

This architecture provides a solid foundation for a high-performance, scalable web application. The use of modern technologies and best practices ensures maintainability while the modular design allows for future enhancements and scaling as needed.
