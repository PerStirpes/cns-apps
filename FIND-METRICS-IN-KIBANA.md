# How to Find Your Database Metrics in Kibana

## ✅ Confirmed: Your metrics ARE in Elasticsearch
- PostgreSQL: 9,953 documents
- Redis: 792 documents

## Where to Find Them in Kibana

### Method 1: Discover (RECOMMENDED - Start Here)

1. **Open Kibana**:
   ```
   https://capstone.es.us-east-1.aws.found.io
   ```

2. **Go to Discover**:
   ```
   Click the hamburger menu (☰) → Analytics → Discover
   ```

3. **Create a Data View** (if not exists):
   - Click "Create a data view" button
   - **Index pattern**: `metrics-postgresqlreceiver.otel-*`
   - **Timestamp field**: `@timestamp`
   - Click "Save data view to Kibana"

4. **Set Time Range**:
   - Click the time picker (top right)
   - Select "Last 24 hours" or "Last 7 days"

5. **You should see documents!** Expand one to see:
   ```
   @timestamp: [timestamp]
   metrics.postgresql.operations: [value]
   resource.attributes.postgresql.database.name: "cns_apps"
   resource.attributes.postgresql.table.name: "public.cache"
   ```

### Method 2: If You Don't See a "Create" Button

1. **Go to Stack Management**:
   ```
   Hamburger menu (☰) → Management → Stack Management
   ```

2. **Click "Data Views"** (under Kibana section)

3. **Click "Create data view"**

4. **Fill in**:
   - Name: `PostgreSQL Metrics`
   - Index pattern: `metrics-postgresqlreceiver.otel-*`
   - Timestamp field: `@timestamp`

5. **Click "Save data view to Kibana"**

6. **Go back to Discover** and select this data view from the dropdown

### Method 3: Dev Tools (See Exact Data)

1. **Go to Dev Tools**:
   ```
   Hamburger menu (☰) → Management → Dev Tools
   ```

2. **Paste and run this query**:
   ```json
   GET metrics-postgresqlreceiver.otel-*/_search
   {
     "size": 10,
     "query": {
       "range": {
         "@timestamp": {
           "gte": "now-24h"
         }
       }
     },
     "sort": [
       {
         "@timestamp": "desc"
       }
     ]
   }
   ```

3. **Click the ▶ (Play) button** - You'll see 10 recent PostgreSQL metrics

4. **For Redis**, change the query to:
   ```json
   GET metrics-redisreceiver.otel-*/_search
   ```

## Metric Field Structure

Your metrics are stored with this structure:

### PostgreSQL Metrics
```json
{
  "@timestamp": 1763180565867,
  "metrics": {
    "postgresql.operations": 0,
    "postgresql.backends": 5,
    "postgresql.commits": 1234,
    "postgresql.db_size": 8388608
  },
  "resource": {
    "attributes": {
      "postgresql.database.name": "cns_apps",
      "postgresql.table.name": "public.cache"
    }
  }
}
```

### Redis Metrics
```json
{
  "@timestamp": 1763180565867,
  "metrics": {
    "redis.commands": 100,
    "redis.memory.used": 1048576,
    "redis.clients.connected": 2
  }
}
```

## Creating Visualizations

Once you can see the data in Discover:

### 1. Create a Line Chart for PostgreSQL Connections

1. **Go to**: Visualize Library (Analytics → Visualizations)
2. **Click**: "Create visualization"
3. **Select**: "Lens"
4. **Data view**: Select `metrics-postgresqlreceiver.otel-*`
5. **Drag**: `metrics.postgresql.backends` to Y-axis
6. **Drag**: `@timestamp` to X-axis
7. **Save**

### 2. Create a Gauge for Redis Memory

1. **Create visualization** → **Lens**
2. **Data view**: `metrics-redisreceiver.otel-*`
3. **Visualization type**: Gauge or Metric
4. **Field**: `metrics.redis.memory.used`
5. **Save**

## Troubleshooting

### "No results found"
- **Check time range**: Extend to "Last 7 days"
- **Check data view pattern**: Must be `metrics-postgresqlreceiver.otel-*` (with the asterisk!)
- **Refresh**: Click the refresh button

### "Index pattern doesn't match any data streams"
- Verify in Dev Tools that data exists:
  ```
  GET _cat/indices/metrics-postgresqlreceiver.otel-*?v
  ```
- You should see the index with document count

### Still don't see it?
Run these commands on your machine:

```bash
# Verify data is really there
bash show-actual-metrics.sh

# Check if collector is running
docker ps | grep otel-collector

# Check collector logs
docker logs cns-apps-otel-collector --tail=50
```

## Quick Verification Queries (Dev Tools)

**Count PostgreSQL metrics:**
```json
GET metrics-postgresqlreceiver.otel-*/_count
{
  "query": {
    "range": { "@timestamp": { "gte": "now-24h" } }
  }
}
```

**Count Redis metrics:**
```json
GET metrics-redisreceiver.otel-*/_count
{
  "query": {
    "range": { "@timestamp": { "gte": "now-24h" } }
  }
}
```

**See what fields are available:**
```json
GET metrics-postgresqlreceiver.otel-*/_mapping
```

## The Metrics You Should See

### PostgreSQL
- `metrics.postgresql.backends` - Active connections
- `metrics.postgresql.operations` - Operations count
- `metrics.postgresql.commits` - Transactions committed
- `metrics.postgresql.db_size` - Database size
- `metrics.postgresql.rows.deleted` - Rows deleted
- `metrics.postgresql.rows.fetched` - Rows fetched
- `metrics.postgresql.rows.inserted` - Rows inserted
- `metrics.postgresql.rows.updated` - Rows updated

### Redis
- `metrics.redis.commands` - Commands per second
- `metrics.redis.memory.used` - Memory used
- `metrics.redis.clients.connected` - Connected clients
- `metrics.redis.keys.expired` - Expired keys
- `metrics.redis.keyspace.hits` - Cache hits
- `metrics.redis.keyspace.misses` - Cache misses

## Screenshot Guide

If you're still stuck, take a screenshot of:
1. Your Discover page showing "No results"
2. The time range picker (top right)
3. The data view selector (top left dropdown)

This will help debug what's wrong.
