# CNS Apps - Observability Setup Documentation

## Overview
This document details the observability infrastructure configured for the CNS Apps demo application, including what's working, what's not, and the technical limitations encountered.

## Architecture

### Current Setup (Working)
```
┌─────────────────────────────────────────────────────────────┐
│                     Elastic Cloud                            │
│  (Elasticsearch, Kibana, APM)                               │
└─────────────────────────────────────────────────────────────┘
                           ▲
                           │ HTTPS (API Key Auth)
                           │
┌──────────────────────────┴──────────────────────────────────┐
│              EDOT Collector (Gateway Mode)                   │
│  - Receives: OTLP (gRPC:4317, HTTP:4318)                    │
│  - Processes: ElasticAPM connector, batch processing        │
│  - Exports: Elasticsearch/OTEL                              │
│  - Collects: Docker container metrics (for dashboards)      │
└──────────────────────────────────────────────────────────────┘
                           ▲
                           │ OTLP
          ┌────────────────┴────────────────┐
          │                                  │
┌─────────┴─────────┐              ┌────────┴─────────────────┐
│  EDOT Collector   │              │   Laravel Octane App     │
│  (Agent Mode)     │              │   (Swoole Workers)       │
│                   │              │                          │
│  Collects:        │              │   ❌ EDOT PHP Installed  │
│  • Host metrics   │              │   ❌ Configured          │
│  • Docker stats   │              │   ❌ NOT Tracing         │
│  • PostgreSQL     │              │                          │
│  • MongoDB        │              │   Reason: Swoole worker  │
│  • Platform logs  │              │   initialization timing  │
└───────────────────┘              └──────────────────────────┘
```

## What's Working ✅

### 1. Infrastructure Metrics (Agent Collector → Elasticsearch)

**Host Metrics** (collected every 60s):
- CPU: `system.cpu.utilization`, `system.cpu.logical.count`
- Memory: `system.memory.utilization`
- Disk I/O
- Filesystem usage
- Network I/O
- Process count
- Load average

**Docker Container Metrics** (collected every 10s):
- Container CPU utilization
- Container memory usage
- Container network I/O (rx/tx bytes)
- Container block I/O

**PostgreSQL Metrics** (collected every 10s):
- Database connection status
- Query performance
- Database: `cns_apps`

**MongoDB Metrics** (via Prometheus exporter, collected every 10s):
- MongoDB server status
- Database statistics
- Collection metrics
- Connection pool status

**Platform Logs**:
- System logs from `/var/log/*.log`
- MongoDB container logs
- Resource detection (host.name, host.arch, host.ip, etc.)

### 2. Application Infrastructure

**Services Running**:
- ✅ Laravel Octane (Swoole) - Port 8000
- ✅ PostgreSQL 16 - Port 5432 (containerized)
- ✅ MongoDB 7 - Port 27017 (containerized)
- ✅ Redis 7 - Port 6379 (containerized)
- ✅ Queue Worker (containerized)
- ✅ Scheduler (containerized)
- ✅ Caddy Web Server - Ports 80, 443 (reverse proxy)

**Database Tables Created**:
- All migrations run successfully
- 13 tables created including users, cache, jobs, data_toolbox_jobs, network_devices, etc.

### 3. EDOT PHP Installation

**Version**: v1.2.0 (ARM64 APK package)

**Installation Method**:
```dockerfile
RUN cd /tmp \
    && curl -L -o elastic-otel-php.apk \
       https://github.com/elastic/elastic-otel-php/releases/download/v1.2.0/elastic-otel-php_1.2.0_aarch64.apk \
    && apk add --allow-untrusted elastic-otel-php.apk \
    && rm elastic-otel-php.apk
```

**Configuration**:
- Location: `/opt/elastic/elastic-otel-php/`
- Extension loaded: ✅ Yes
- Extension enabled: ✅ Yes (`elastic_otel.enabled = 1`)
- Auto-instrumentation: ✅ Configured (`OTEL_PHP_AUTOLOAD_ENABLED=true`)

**Environment Variables**:
```bash
OTEL_SERVICE_NAME=Laravel-web
OTEL_EXPORTER_OTLP_ENDPOINT=http://edot-collector-gateway:4318
OTEL_EXPORTER_OTLP_PROTOCOL=http/protobuf
OTEL_EXPORTER_OTLP_INSECURE=true
OTEL_PHP_AUTOLOAD_ENABLED=true
ELASTIC_OTEL_ENABLED=true
ELASTIC_OTEL_LOG_LEVEL=INFO
```

**OpAMP Configuration** (Central Management):
```bash
ELASTIC_OTEL_OPAMP_ENDPOINT=https://capstone.es.us-east-1.aws.found.io/v1/opamp
ELASTIC_OTEL_OPAMP_HEADERS=Authorization=ApiKey [REDACTED]
```

## What's NOT Working ❌

### Application Performance Monitoring (APM) - Traces

**Status**: EDOT PHP installed and configured but **NOT generating traces**

**Root Cause**: Laravel Octane + Swoole incompatibility with EDOT PHP auto-instrumentation

**Technical Details**:

The issue is a timing problem in how Swoole workers are initialized:

1. **PHP Process Starts** → EDOT C extension loads
2. **EDOT Initializes** → Reads environment variables at extension load time
3. **Swoole Master Process** → Forks worker processes
4. **Worker Processes Start** → May not inherit OTEL env vars properly
5. **Laravel Application Boots** → Too late, EDOT already initialized

**Attempted Solutions**:

1. ✅ **Environment Variable Injection via Octane Listener**
   - Created `SetupOpenTelemetryForWorker` listener
   - Hooks into `WorkerStarting` event
   - Successfully sets env vars via `putenv()`, `$_ENV`, and `$_SERVER`
   - **Result**: Variables are set but EDOT extension already initialized
   - **Verification**: `http://localhost:8000/api/otel-debug` confirms vars are present

2. ✅ **Network Connectivity Verified**
   - App container → Gateway collector: ✅ Working
   - Both on same Docker network (`172.18.0.0/16`)
   - DNS resolution working (`edot-collector-gateway` → `172.18.0.3`)
   - Port 4318 responding correctly (405 for GET is expected)

3. ✅ **Configuration Corrections**
   - Changed endpoint from `host.docker.internal:4318` to `edot-collector-gateway:4318`
   - Added `OTEL_EXPORTER_OTLP_INSECURE=true` for HTTP endpoint
   - Enabled stderr logging in EDOT configuration

**Known Issue**: This is a documented limitation with OpenTelemetry PHP and long-running PHP processes (Swoole, RoadRunner, FrankenPHP). See: https://github.com/open-telemetry/opentelemetry-php/issues/1496

## Configuration Files

### Docker Compose

**Main Application**: `docker-compose.yml`
- Services: app, caddy, postgres, redis, queue, scheduler
- EDOT PHP env vars configured for all PHP services

**Observability Stack**: `docker-compose.otel.yml`
- Services: mongo, mongodb-exporter, otel-collector-agent, otel-collector-gateway
- Network: `cns-apps_cns-network` (external)

### EDOT Collectors

**Gateway Collector**: `otel-collector-config-gateway.yml`
- Receivers: OTLP (gRPC, HTTP), docker_stats
- Processors: batch, elasticapm
- Exporters: elasticsearch/otel, debug
- Pipelines: metrics, traces, logs

**Agent Collector**: `otel-collector-config-agent.yml`
- Receivers: hostmetrics, docker_stats, postgresql, prometheus/mongodb, filelog
- Processors: resourcedetection, batch
- Exporters: elasticsearch/otel, debug
- Pipelines: metrics/host, metrics/docker, metrics/postgresql, metrics/mongodb, logs

### Laravel Application

**Octane Listener**: `app/Listeners/SetupOpenTelemetryForWorker.php`
- Registered in: `app/Providers/AppServiceProvider.php`
- Event: `WorkerStarting::class`
- Purpose: Inject OTEL env vars into worker processes
- Status: Working but timing issue prevents EDOT initialization

**Debug Endpoint**: `GET /api/otel-debug`
- Verifies OTEL configuration in worker processes
- Shows extension status and environment variables

## Metrics Available in Elastic Cloud

### Infrastructure Metrics
- `system.cpu.*` - CPU utilization and count
- `system.memory.*` - Memory utilization
- `system.disk.*` - Disk I/O
- `system.filesystem.*` - Filesystem usage
- `system.network.*` - Network I/O
- `system.processes.*` - Process count
- `system.load.*` - System load

### Container Metrics
- `container.cpu.utilization` - Per-container CPU usage
- `container.memory.usage.total` - Per-container memory usage
- `container.memory.percent` - Memory percentage
- `container.network.io.usage.rx_bytes` - Network received
- `container.network.io.usage.tx_bytes` - Network transmitted
- `container.blockio.io_service_bytes_recursive` - Block I/O

### Database Metrics
- PostgreSQL connection and query metrics
- MongoDB server and collection statistics

## Known Limitations

1. **No Application Traces**: Due to Swoole worker initialization timing
2. **No Distributed Tracing**: Cannot trace requests through the application
3. **No Code-Level Insights**: Cannot see function-level performance
4. **No Error Tracking**: Application errors not automatically captured in APM

## Access URLs

- Application: http://localhost:8000
- Admin Dashboard: http://localhost:8000/admin
- API Health: http://localhost:8000/api/health
- OTEL Debug: http://localhost:8000/api/otel-debug
- Elastic Cloud: https://capstone.es.us-east-1.aws.found.io

## Next Steps / Options

### Option 1: Accept Infrastructure-Only Monitoring
- Current setup provides comprehensive infrastructure observability
- Good for system health, resource usage, and database performance
- Missing: application-level insights

### Option 2: PHP-FPM Sidecar
- Run parallel PHP-FPM container alongside Octane
- Route subset of traffic through FPM for tracing
- Trade-off: Additional resource overhead

### Option 3: Manual OpenTelemetry SDK
- Bypass auto-instrumentation
- Manually instantiate tracer in application code
- More control but requires code changes

### Option 4: Alternative APM Agent
- Consider traditional Elastic APM PHP agent (without ZTS)
- Note: Performance implications

## Commands Reference

### Check EDOT PHP Status
```bash
docker exec cns-apps-octane php -m | grep elastic_otel
docker exec cns-apps-octane php --ri elastic_otel
```

### Generate Test Traffic
```bash
bash simulate-traffic.sh
```

### View Collector Logs
```bash
docker logs edot-collector-gateway
docker logs edot-collector-agent
```

### Restart Services
```bash
docker-compose restart app queue scheduler
docker-compose -f docker-compose.otel.yml restart
```

### Run Migrations
```bash
docker exec cns-apps-octane php artisan migrate --force
```

## Troubleshooting

### Application Returns 500 Errors
- **Cause**: Missing database tables
- **Solution**: `docker exec cns-apps-octane php artisan migrate --force`

### Containers Not Starting
- **Cause**: Disk space issues
- **Solution**: `docker system prune -a && docker volume prune`

### Metrics Not Appearing
- **Check**: Collector logs for errors
- **Check**: Elastic API key is valid
- **Check**: Network connectivity between containers

## Technical Stack

- **PHP**: 8.3-cli-alpine
- **Laravel**: 12.x
- **Octane**: Swoole server
- **PostgreSQL**: 16-alpine
- **MongoDB**: 7
- **Redis**: 7-alpine
- **EDOT PHP**: v1.2.0
- **EDOT Collector**: elastic-agent:9.2.1
- **Platform**: Docker on macOS (ARM64/Apple Silicon)

## Last Updated
November 16, 2025

## Contributors
- Setup and configuration by Claude Code
- Based on Elastic's EDOT PHP and OpenTelemetry standards



======================================================

Compiled findings about the EDOT PHP SDK structure and manual instrumentation possibilities:

  EDOT PHP SDK Investigation Findings

  Based on my exploration of the EDOT PHP installation at /opt/elastic/elastic-otel-php/, here's what I discovered:

  SDK Architecture

  Installation Structure:
  /opt/elastic/elastic-otel-php/
  ├── php/
  │   ├── ElasticOTel/              # Elastic-specific extensions
  │   │   ├── PhpPartFacade.php     # Main bootstrap facade
  │   │   ├── InstrumentationBridge.php  # Hooks into PHP functions
  │   │   ├── RemoteConfigHandler.php    # OpAMP integration
  │   │   ├── Traces/
  │   │   │   └── ElasticRootSpan.php
  │   │   └── HttpTransport/, Log/, Util/
  │   ├── OpenTelemetry/            # Standard OTel components
  │   │   ├── Contrib/
  │   │   │   └── Otlp/             # OTLP exporter
  │   │   └── Instrumentation/
  │   │       └── hook.php          # Function hooking API
  │   ├── vendor_83/                # PHP 8.3 dependencies
  │   │   └── open-telemetry/
  │   │       ├── api/              # OpenTelemetry API
  │   │       ├── sdk/              # OpenTelemetry SDK
  │   │       ├── opentelemetry-auto-laravel/  # Laravel instrumentation
  │   │       ├── opentelemetry-auto-pdo/      # Database instrumentation
  │   │       ├── opentelemetry-auto-curl/     # HTTP client instrumentation
  │   │       └── exporter-otlp/    # OTLP exporter
  │   └── bootstrap_php_part.php    # Entry point

  Key SDK Components

  1. Globals API (OpenTelemetry\API\Globals)

  This is the main entry point for accessing instrumentation:

  use OpenTelemetry\API\Globals;

  // Access the tracer provider
  $tracerProvider = Globals::tracerProvider();

  // Get a tracer instance
  $tracer = $tracerProvider->getTracer(
      'your-service-name',
      '1.0.0',  // version (optional)
      'https://opentelemetry.io/schemas/1.30.0'  // schema URL (optional)
  );

  2. TracerProvider Interface

  Located at /opt/elastic/elastic-otel-php/php/vendor_83/open-telemetry/api/Trace/TracerProviderInterface.php:

  interface TracerProviderInterface
  {
      public function getTracer(
          string $name,
          ?string $version = null,
          ?string $schemaUrl = null,
          iterable $attributes = [],
      ): TracerInterface;
  }

  3. Span Creation Pattern

  Found in the Laravel HTTP Kernel hook at
  /opt/elastic/elastic-otel-php/php/vendor_83/open-telemetry/opentelemetry-auto-laravel/src/Hooks/Illuminate/Contracts/Http/Kernel.php:

  use OpenTelemetry\API\Globals;
  use OpenTelemetry\API\Trace\SpanKind;
  use OpenTelemetry\Context\Context;
  use OpenTelemetry\SemConv\TraceAttributes;

  // Create a span builder
  $builder = $tracer
      ->spanBuilder('operation-name')
      ->setSpanKind(SpanKind::KIND_SERVER)
      ->setAttribute(TraceAttributes::HTTP_REQUEST_METHOD, 'GET')
      ->setAttribute(TraceAttributes::URL_FULL, 'http://example.com');

  // Start the span
  $span = $builder->startSpan();

  // Activate the span context
  $scope = $span->activate();

  try {
      // Your application code here

      // Set additional attributes
      $span->setAttribute('custom.attribute', 'value');

  } catch (\Throwable $e) {
      // Record exception
      $span->recordException($e);
      $span->setStatus(StatusCode::STATUS_ERROR, $e->getMessage());
      throw $e;
  } finally {
      // End the span
      $span->end();
      $scope->detach();
  }

  Bootstrap Process Timing Issue

  Current Bootstrap Flow:
  1. PHP Process Starts
     ↓
  2. C Extension Loads (elastic_otel.so)
     ↓
  3. EDOT C Extension Initializes
     ├─ Reads OTEL_* environment variables at extension load time
     ├─ Calls PhpPartFacade::bootstrap() (PHP side)
     └─ Initializes TracerProvider singleton
     ↓
  4. Swoole Master Process Starts
     ↓
  5. Swoole Forks Worker Processes
     ↓
  6. Worker Process Starts
     ↓
  7. Laravel Application Boots
     ↓
  8. WorkerStarting Event Fires ⚠️ TOO LATE
     └─ Our listener sets environment variables
        (but EDOT already initialized in step 3)

  The Critical Issue:

  From PhpPartFacade.php:bootstrap():
  public static function bootstrap(...): bool
  {
      self::$wasBootstrapCalled = true;

      if (self::$singletonInstance !== null) {
          BootstrapStageLogger::logCritical(
              'bootstrap() is called even though singleton instance is already created',
              ...
          );
          return false;
      }
      // Bootstrap happens ONCE at extension load time
      // Environment variables are read HERE
  }

  The bootstrap is designed to run exactly once per PHP process. Once $singletonInstance is created, it cannot be re-initialized.

  Available Auto-Instrumentation Libraries

  EDOT PHP includes these auto-instrumentation libraries:

  - opentelemetry-auto-laravel: HTTP requests, console commands, queue workers
  - opentelemetry-auto-pdo: PDO database queries (PostgreSQL, MySQL, etc.)
  - opentelemetry-auto-mysqli: MySQLi database queries
  - opentelemetry-auto-postgresql: PostgreSQL-specific instrumentation
  - opentelemetry-auto-curl: HTTP client requests via cURL
  - opentelemetry-auto-http-async: Async HTTP requests

  All of these work via the function hooking mechanism in InstrumentationBridge.php.

  Manual SDK Instantiation Approach

  Theoretical Approach (not tested):

  The SDK provides access to the tracer through Globals::tracerProvider(), which should work even if auto-instrumentation failed to initialize
  properly. You could:

  1. Access the existing tracer (if EDOT initialized):
  use OpenTelemetry\API\Globals;

  $tracer = Globals::tracerProvider()->getTracer('Laravel-web');

  2. Create spans manually in your Laravel middleware/service provider:
  namespace App\Http\Middleware;

  use OpenTelemetry\API\Globals;
  use OpenTelemetry\API\Trace\SpanKind;
  use OpenTelemetry\API\Trace\StatusCode;
  use OpenTelemetry\SemConv\TraceAttributes;

  class OpenTelemetryMiddleware
  {
      public function handle($request, $next)
      {
          $tracer = Globals::tracerProvider()->getTracer('Laravel-web', '1.0.0');

          $span = $tracer
              ->spanBuilder($request->method() . ' ' . $request->path())
              ->setSpanKind(SpanKind::KIND_SERVER)
              ->setAttribute(TraceAttributes::HTTP_REQUEST_METHOD, $request->method())
              ->setAttribute(TraceAttributes::URL_FULL, $request->fullUrl())
              ->setAttribute(TraceAttributes::URL_PATH, $request->path())
              ->startSpan();

          $scope = $span->activate();

          try {
              $response = $next($request);

              $span->setAttribute(TraceAttributes::HTTP_RESPONSE_STATUS_CODE, $response->status());

              return $response;
          } catch (\Throwable $e) {
              $span->recordException($e);
              $span->setStatus(StatusCode::STATUS_ERROR, $e->getMessage());
              throw $e;
          } finally {
              $span->end();
              $scope->detach();
          }
      }
  }

  Critical Questions About Manual Approach

  1. Will Globals::tracerProvider() work?
  - The SDK initializes via the C extension even if auto-instrumentation hooks fail
  - Globals::tracerProvider() should return a valid tracer instance
  - The tracer should be able to export traces via OTLP

  2. Will environment variables be respected?
  - If EDOT initialized before Swoole workers, the master process's OTEL_* env vars are used
  - Your docker-compose.yml sets these at container level, so they should be available during C extension load
  - Hypothesis: The exporter endpoint should be configured correctly from container env vars

  3. What's the risk?
  - You'd bypass Laravel auto-instrumentation hooks (no automatic HTTP request tracing)
  - You'd need to manually instrument every entry point (HTTP, queue, console)
  - More code to maintain
  - May still have context propagation issues between workers
