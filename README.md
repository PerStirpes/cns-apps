# CNS Apps - Laravel 11 + Octane + Caddy Demo

A modern, high-performance Laravel 11 application demonstrating best practices for building scalable web applications with Laravel Octane, Caddy, and a comprehensive toolbox architecture.

## Tech Stack

- **PHP 8.3** - Latest PHP version for optimal performance
- **Laravel 11** - Latest Laravel framework
- **Laravel Octane** (Swoole) - In-memory application server for blazing-fast performance
- **Caddy 2** - Modern web server with automatic HTTPS
- **Livewire 3** - Reactive full-stack framework
- **Filament 3** - Admin panel and form builder
- **PostgreSQL 16** - Primary relational database
- **MongoDB 7** - Document database for flexible data storage
- **Redis 7** - Caching, sessions, and queue management
- **Docker** - Containerization for consistent environments

## Features

- Octane-powered high-performance API
- Admin panel with Filament
- Reactive UI components with Livewire
- Multi-database support (PostgreSQL + MongoDB)
- Redis-backed caching and queuing
- Scheduled job system
- REST API with health checks
- Docker-based development environment
- Production-ready configuration
- Future-proof for FrankenPHP migration

## Prerequisites

- Docker Desktop installed and running
- Docker Compose v2+
- Git
- Existing PostgreSQL and MongoDB containers (or modify docker-compose.yml to include them)

## Quick Start

### 1. Clone and Setup

```bash
# Clone the repository
cd cns-apps

# Copy environment file
cp .env.example .env

# Generate application key
docker-compose run --rm app php artisan key:generate
```

### 2. Configure Environment

Edit `.env` and update these values if needed:

```env
DB_HOST=host.docker.internal
DB_PORT=5432
DB_DATABASE=cns_apps
DB_USERNAME=postgres
DB_PASSWORD=postgres

MONGODB_HOST=host.docker.internal
MONGODB_PORT=27017
```

### 3. Build and Start Services

```bash
# Build Docker images
docker-compose build

# Start all services
docker-compose up -d

# Check service status
docker-compose ps
```

### 4. Run Database Migrations

```bash
# Run migrations
docker-compose exec app php artisan migrate

# (Optional) Seed database
docker-compose exec app php artisan db:seed
```

### 5. Access the Application

- **Main Application**: http://localhost
- **Admin Panel**: http://localhost/admin
- **API Health Check**: http://localhost/api/health
- **API Documentation**: See [API Endpoints](#api-endpoints) section

## Development Commands

### Application Management

```bash
# View logs
docker-compose logs -f app

# Access application shell
docker-compose exec app sh

# Run artisan commands
docker-compose exec app php artisan [command]

# Clear caches
docker-compose exec app php artisan cache:clear
docker-compose exec app php artisan config:clear
docker-compose exec app php artisan route:clear
```

### Queue Workers

```bash
# View queue worker logs
docker-compose logs -f queue

# Restart queue workers
docker-compose restart queue
```

### Scheduled Jobs

```bash
# View scheduler logs
docker-compose logs -f scheduler

# Run scheduled command manually
docker-compose exec app php artisan app:collect-data
```

## API Endpoints

### Health & Status

- `GET /api/health` - System health check
- `GET /api/system/info` - Application information
- `GET /api/time` - Current server time

### Database Testing

- `GET /api/database/pgsql/test` - Test PostgreSQL connection
- `GET /api/database/mongodb/test` - Test MongoDB connection

### Cache Testing

- `POST /api/cache/test` - Store value in cache
- `GET /api/cache/test` - Retrieve value from cache

### Queue Testing

- `POST /api/queue/test` - Dispatch test job to queue

## Project Structure

```
cns-apps/
├── app/
│   ├── Console/Commands/       # Scheduled commands
│   ├── Http/Controllers/       # HTTP controllers
│   ├── Jobs/                   # Queue jobs
│   ├── Livewire/              # Livewire components
│   ├── Models/                # Eloquent models
│   └── Filament/              # Filament resources
├── config/                    # Configuration files
├── database/                  # Migrations and seeders
├── docker-compose.yml         # Development environment
├── docker-compose.production.yml  # Production template
├── Dockerfile                 # Application container
├── Caddyfile                 # Caddy configuration
├── docs/                     # Additional documentation
│   ├── ARCHITECTURE.md       # Architecture decisions
│   └── DEPLOYMENT.md         # Deployment guide
└── routes/
    ├── api.php              # API routes
    ├── web.php              # Web routes
    └── console.php          # Scheduled tasks
```

## Database Connections

### PostgreSQL (Default)

```php
DB::connection('pgsql')->table('users')->get();
```

### MongoDB

```php
DB::connection('mongodb')->collection('logs')->get();
```

## Troubleshooting

### Services Won't Start

```bash
# Check for port conflicts
lsof -i :80
lsof -i :443
lsof -i :8000

# Restart Docker
docker-compose down
docker-compose up -d
```

### Database Connection Errors

```bash
# Test PostgreSQL connection
docker-compose exec app php artisan tinker
>>> DB::connection('pgsql')->getPdo();

# Test MongoDB connection
>>> DB::connection('mongodb')->getMongoDB();
```

### Redis Connection Errors

```bash
# Test Redis
docker-compose exec redis redis-cli ping

# Clear Redis cache
docker-compose exec app php artisan cache:clear
```

### Permission Issues

```bash
# Fix storage permissions
docker-compose exec app chmod -R 775 storage bootstrap/cache
docker-compose exec app chown -R www-data:www-data storage bootstrap/cache
```

## Performance Tuning

### Octane Configuration

Edit `config/octane.php` to adjust:
- Worker count (default: auto)
- Max requests per worker
- Memory limits

### Redis Optimization

For production, configure Redis persistence and memory limits in `docker-compose.production.yml`.

## Testing

```bash
# Run tests
docker-compose exec app php artisan test

# Run specific test
docker-compose exec app php artisan test --filter=ExampleTest
```

## Production Deployment

See [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) for production deployment instructions.

## Architecture

See [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) for detailed architecture documentation.

## Future: FrankenPHP Migration

This application is designed to easily migrate to FrankenPHP, which will combine Caddy and Octane into a single, more efficient process. See deployment documentation for migration details.

## Contributing

1. Create a feature branch
2. Make your changes
3. Run tests
4. Submit a pull request

## License

This is a demo application for internal use.

## Support

For issues or questions, contact the development team.
