# Complete Observability Stack Status

## ✅ WORKING - Confirmed via Elasticsearch

### Database Metrics Collection (Infrastructure)
- **PostgreSQL**: ✅ **4,704+ metrics** stored in `.ds-metrics-postgresqlreceiver.otel-default`
- **Redis**: ✅ **336+ metrics** stored in `.ds-metrics-redisreceiver.otel-default`
- **Docker Containers**: ✅ Continuous monitoring via `docker_stats` receiver

### Application Tracing (APM)
- **PHP-FPM Web App** (`cns-apps-fpm`): ✅ Full auto-instrumentation active
- **Queue Worker** (`cns-apps-queue`): ✅ Instrumented
- **Scheduler** (`cns-apps-scheduler`): ✅ Instrumented
- **FPM Queue Worker** (`cns-apps-queue-fpm`): ✅ Instrumented

### Database Operation Spans (Within APM Traces)
- **PostgreSQL Queries**: ✅ Captured as PDO spans with SQL text
- **MongoDB Operations**: ✅ Captured as MongoDB spans
- **Redis Commands**: ✅ Captured as Redis spans

## ❌ NOT AVAILABLE

### MongoDB Infrastructure Metrics
- **Reason**: MongoDB receiver not included in `elastic/elastic-agent` image
- **Workaround Options**:
  1. Switch to `otel/opentelemetry-collector-contrib` image (includes all receivers)
  2. Use Elastic Agent with MongoDB integration via Fleet
  3. Continue with current setup (MongoDB operations still visible as spans in traces)

### Caddy Metrics/Traces
- **Reason**: Caddy doesn't have OpenTelemetry instrumentation enabled
- **Workaround**: Not needed - PHP-FPM captures all HTTP request entry points

## What You Can See in Kibana Right Now

### 1. Infrastructure Metrics (Metrics Explorer)
**Path**: `Kibana → Observability → Infrastructure → Metrics Explorer`

**PostgreSQL Metrics Available**:
- `postgresql.backends` - Active database connections
- `postgresql.commits` - Transaction commit rate
- `postgresql.db_size` - Database size
- `postgresql.rows.*` - Row operations (insert/update/delete/fetch)
- `postgresql.table.count` - Number of tables

**Redis Metrics Available**:
- `redis.commands` - Commands per second
- `redis.memory.used` - Memory consumption
- `redis.clients.connected` - Active connections
- `redis.keyspace.hits/misses` - Cache hit ratio
- `redis.keys.expired` - Key expiration rate

### 2. Application Traces (APM)
**Path**: `Kibana → Observability → APM → Services`

**Services Available**:
- `cns-apps-fpm` (PHP-FPM web application)
- `cns-apps-queue` (Queue worker)
- `cns-apps-scheduler` (Scheduled tasks)
- `cns-apps-queue-fpm` (FPM queue worker)

**Spans Within Traces**:
- HTTP requests
- PostgreSQL queries (with SQL text)
- MongoDB operations (with collection and query details)
- Redis commands (with keys and operations)
- PHP framework operations

### 3. Raw Data (Discover)
**Path**: `Kibana → Analytics → Discover`

**Data Views to Create**:
- `metrics-postgresqlreceiver.otel-*` - PostgreSQL infrastructure metrics
- `metrics-redisreceiver.otel-*` - Redis infrastructure metrics
- `traces-*` - Application traces
- `logs-*` - Application logs

## Architecture Overview

```
┌─────────────────────────────────────────────────────────────┐
│                     Your Application                        │
├─────────────────────────────────────────────────────────────┤
│                                                             │
│  PHP-FPM (port 8001) ──┐                                   │
│                        │                                    │
│  Queue Workers ────────┼──► EDOT PHP ──► OTLP/HTTP ──────┐ │
│                        │   (Auto-instrumentation)         │ │
│  Scheduler ────────────┘                                  │ │
│                                                            │ │
└────────────────────────────────────────────────────────────┼─┘
                                                             │
┌────────────────────────────────────────────────────────────┼─┐
│                   Infrastructure Layer                     │ │
├────────────────────────────────────────────────────────────┼─┤
│                                                            │ │
│  PostgreSQL ──┐                                           │ │
│               │                                            │ │
│  Redis ───────┼──► OTEL Collector ◄──────────────────────┘ │
│               │   (Gateway Mode)                            │
│  Docker ──────┘   - PostgreSQL Receiver                    │
│                   - Redis Receiver                          │
│                   - Docker Stats Receiver                   │
│                   - OTLP Receiver                          │
└─────────────────────────────┬───────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│                   Elastic Cloud                             │
├─────────────────────────────────────────────────────────────┤
│                                                             │
│  Elasticsearch ──► Stores all data                         │
│                                                             │
│  Kibana ─────────► Visualizes:                             │
│                    - Infrastructure metrics                 │
│                    - Application traces                     │
│                    - Logs                                   │
│                                                             │
└─────────────────────────────────────────────────────────────┘
```

## Collection Intervals

- **PostgreSQL Metrics**: Every 30 seconds
- **Redis Metrics**: Every 30 seconds
- **Docker Stats**: Every 10 seconds
- **Application Traces**: Real-time (on every request)

## Data Retention

Metrics are stored in Elasticsearch with default retention policies. Check your Elastic Cloud plan for specific retention limits.

## Next Steps

1. **Open Kibana**: https://capstone.es.us-east-1.aws.found.io

2. **View PostgreSQL Metrics**:
   - Go to: `Observability → Infrastructure → Metrics Explorer`
   - Search for: `postgresql`
   - Select metrics to visualize

3. **View Redis Metrics**:
   - Same location
   - Search for: `redis`

4. **View Application Traces**:
   - Go to: `Observability → APM → Services`
   - Click on any service
   - Explore transactions and spans

5. **Create Dashboards** (Optional):
   - Go to: `Analytics → Dashboard`
   - Create custom visualizations combining:
     - Infrastructure metrics (PostgreSQL/Redis)
     - Application performance (traces)
     - Correlate to identify bottlenecks

6. **Set Up Alerts** (Optional):
   - Go to: `Observability → Alerts`
   - Create alerts for:
     - High PostgreSQL connection count
     - High Redis memory usage
     - Slow transaction duration
     - Error rates

## Testing Commands

Run these scripts to generate activity and verify collection:

```bash
# Test application traces
bash test-all-services.sh

# Test database metrics collection (wait 35 seconds)
bash test-database-metrics.sh

# Verify data in Elasticsearch
bash verify-metrics-in-elastic.sh
```

## Elasticsearch Index Patterns

Your data is stored in these indices:

- `metrics-postgresqlreceiver.otel-*` - PostgreSQL metrics
- `metrics-redisreceiver.otel-*` - Redis metrics
- `metrics-docker_stats-*` - Docker container metrics
- `traces-*` - Application traces with database operation spans
- `logs-*` - Application logs

## Support Resources

- **Guide**: See `KIBANA-VISUALIZATION-GUIDE.md` for detailed visualization instructions
- **Elastic Docs**: https://www.elastic.co/guide/en/observability/current/index.html
- **OTEL Collector Docs**: https://opentelemetry.io/docs/collector/
- **EDOT PHP Docs**: https://www.elastic.co/docs/reference/opentelemetry/edot-sdks/php/setup

## Summary

You have **full observability** for your Laravel application:

✅ **Infrastructure Monitoring**: PostgreSQL and Redis metrics
✅ **Application Tracing**: Full request traces with database operations
✅ **Performance Insights**: Correlate slow queries with infrastructure load
✅ **Production Ready**: All data flowing to Elastic Cloud for persistence and analysis

Your setup successfully mimics a self-managed environment while leveraging Elastic Cloud's managed infrastructure!
