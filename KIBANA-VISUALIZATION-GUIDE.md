# Database Metrics Visualization Guide

## ✅ Confirmed Working

Your OTEL Collector is successfully collecting and sending metrics to Elasticsearch:

- **PostgreSQL**: 4,704+ metrics documents
- **Redis**: 336+ metrics documents
- **Docker Containers**: Continuous monitoring

## How to View Metrics in Kibana

### Option 1: Metrics Explorer (Recommended)

1. **Navigate to Metrics Explorer:**
   ```
   Kibana → Observability → Infrastructure → Metrics Explorer
   ```

2. **View PostgreSQL Metrics:**
   - Click "Add metric"
   - Search for: `postgresql`
   - You'll see metrics like:
     - `postgresql.backends` - Active connections
     - `postgresql.commits` - Transaction commits
     - `postgresql.database.count` - Number of databases
     - `postgresql.db_size` - Database size
     - `postgresql.rows.deleted/fetched/inserted/updated`
     - `postgresql.table.count` - Number of tables

3. **View Redis Metrics:**
   - Click "Add metric"
   - Search for: `redis`
   - You'll see metrics like:
     - `redis.commands` - Commands per second
     - `redis.commands.processed` - Total commands processed
     - `redis.memory.used` - Memory usage
     - `redis.keys.expired` - Expired keys
     - `redis.cpu.time` - CPU time
     - `redis.clients.connected` - Connected clients

### Option 2: Discover (Raw Data)

1. **Go to Discover:**
   ```
   Kibana → Analytics → Discover
   ```

2. **Create/Select Data View:**
   - Click "Create data view" or select existing
   - Pattern: `metrics-postgresqlreceiver.otel-*` or `metrics-redisreceiver.otel-*`
   - Or use wildcard: `metrics-*`

3. **Add Filters:**
   ```
   data_stream.dataset: postgresqlreceiver.otel
   ```
   or
   ```
   data_stream.dataset: redisreceiver.otel
   ```

4. **View Fields:**
   - Expand documents to see all PostgreSQL/Redis metrics
   - Add columns for specific metrics you want to track

### Option 3: Dev Tools (Advanced Queries)

1. **Go to Dev Tools:**
   ```
   Kibana → Management → Dev Tools
   ```

2. **Query PostgreSQL Metrics:**
   ```json
   GET metrics-postgresqlreceiver.otel-*/_search
   {
     "size": 10,
     "query": {
       "range": { "@timestamp": { "gte": "now-1h" } }
     },
     "sort": [ { "@timestamp": "desc" } ]
   }
   ```

3. **Query Redis Metrics:**
   ```json
   GET metrics-redisreceiver.otel-*/_search
   {
     "size": 10,
     "query": {
       "range": { "@timestamp": { "gte": "now-1h" } }
     },
     "sort": [ { "@timestamp": "desc" } ]
   }
   ```

4. **See All Available Metrics:**
   ```json
   GET metrics-*/_search
   {
     "size": 0,
     "aggs": {
       "datasets": {
         "terms": { "field": "data_stream.dataset", "size": 20 }
       }
     }
   }
   ```

### Option 4: Create Dashboards

1. **Go to Dashboards:**
   ```
   Kibana → Analytics → Dashboard
   ```

2. **Create New Dashboard**

3. **Add Visualizations:**
   - **Line Chart**: PostgreSQL connections over time
     - Metric: `postgresql.backends`
     - X-axis: `@timestamp`

   - **Gauge**: Redis memory usage
     - Metric: `redis.memory.used`

   - **Bar Chart**: PostgreSQL query operations
     - Metrics: `postgresql.rows.fetched`, `postgresql.rows.inserted`

   - **Metric**: Redis commands per second
     - Metric: `redis.commands`

## Available PostgreSQL Metrics

| Metric | Description |
|--------|-------------|
| `postgresql.backends` | Number of active connections |
| `postgresql.bgwriter.buffers.allocated` | Buffers allocated |
| `postgresql.bgwriter.buffers.writes` | Buffers written |
| `postgresql.commits` | Transaction commits |
| `postgresql.database.count` | Number of databases |
| `postgresql.db_size` | Database size in bytes |
| `postgresql.operations` | Insert/update/delete operations |
| `postgresql.rollbacks` | Transaction rollbacks |
| `postgresql.rows.deleted` | Rows deleted |
| `postgresql.rows.fetched` | Rows fetched |
| `postgresql.rows.inserted` | Rows inserted |
| `postgresql.rows.updated` | Rows updated |
| `postgresql.table.count` | Number of tables |

## Available Redis Metrics

| Metric | Description |
|--------|-------------|
| `redis.clients.connected` | Connected clients |
| `redis.clients.max_input_buffer` | Max input buffer |
| `redis.clients.max_output_buffer` | Max output buffer |
| `redis.commands` | Commands per second |
| `redis.commands.processed` | Total commands processed |
| `redis.cpu.time` | CPU time used |
| `redis.keys.evicted` | Evicted keys |
| `redis.keys.expired` | Expired keys |
| `redis.keyspace.hits` | Cache hits |
| `redis.keyspace.misses` | Cache misses |
| `redis.memory.used` | Memory used in bytes |
| `redis.replication.offset` | Replication offset |

## Combining with APM Traces

**Best Practice**: Correlate infrastructure metrics with application traces

1. **View a slow transaction in APM:**
   ```
   Kibana → Observability → APM → Services → cns-apps-fpm
   ```

2. **Check corresponding database metrics at that time:**
   - Note the timestamp of the slow transaction
   - Go to Metrics Explorer
   - Set time range to that period
   - View PostgreSQL connection count, query rates
   - View Redis memory usage, command rates

3. **Identify bottlenecks:**
   - High `postgresql.backends` during slow periods = connection pool exhaustion
   - High `redis.memory.used` = potential memory pressure
   - High `redis.keyspace.misses` = cache inefficiency

## Quick Access Links

- **Kibana Home**: https://capstone.es.us-east-1.aws.found.io
- **Metrics Explorer**: Kibana → Observability → Infrastructure → Metrics Explorer
- **APM**: Kibana → Observability → APM
- **Discover**: Kibana → Analytics → Discover
- **Dev Tools**: Kibana → Management → Dev Tools

## Troubleshooting

If you don't see metrics:

1. **Check collector is running:**
   ```bash
   docker ps | grep otel-collector
   ```

2. **Check for errors:**
   ```bash
   docker logs cns-apps-otel-collector --tail=50
   ```

3. **Verify indices exist:**
   ```bash
   curl -X GET "https://capstone.es.us-east-1.aws.found.io/_cat/indices/metrics-*?v" \
     -H "Authorization: ApiKey YOUR_API_KEY"
   ```

4. **Restart collector:**
   ```bash
   docker-compose -f docker-compose.otel.yml restart otel-collector
   ```
