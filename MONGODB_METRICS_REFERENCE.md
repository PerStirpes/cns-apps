# 📊 MongoDB OpenTelemetry Metrics Reference

Complete guide to MongoDB metrics available through the Prometheus Exporter → OTEL Collector → Elasticsearch.

---

## 🔥 CRITICAL METRICS (Monitor These First!)

### 1. **Connections**
Monitor connection pool health and prevent connection exhaustion.

| Metric | Current Value | Description |
|--------|---------------|-------------|
| `mongodb_ss_connections{conn_type="current"}` | 3 | Current active connections |
| `mongodb_ss_connections{conn_type="available"}` | 838,857 | Available connections remaining |
| `mongodb_ss_connections{conn_type="active"}` | 1 | Connections currently processing |
| `mongodb_ss_connections{conn_type="rejected"}` | 0 | Rejected connections (⚠️ should be 0) |
| `mongodb_ss_connections{conn_type="totalCreated"}` | 303 | Total connections created since start |

**Alert if:** `rejected > 0` or `available < 100`

---

### 2. **Memory Usage**
Track MongoDB memory consumption.

| Metric | Current Value | Description |
|--------|---------------|-------------|
| `mongodb_ss_mem_resident` | 171 MB | Physical RAM used by MongoDB |
| `mongodb_ss_mem_virtual` | 536 MB | Total virtual memory address space |
| `mongodb_ss_mem_bits` | 64 | Architecture (32 or 64 bit) |

**Alert if:** `resident` approaching system RAM limits

---

### 3. **Network I/O**
Monitor data transfer and throughput.

| Metric | Current Value | Description |
|--------|---------------|-------------|
| `mongodb_ss_network_bytesIn` | 633,845 bytes | Total bytes received |
| `mongodb_ss_network_bytesOut` | 16,738,438 bytes | Total bytes sent |
| `mongodb_ss_network_numRequests` | Counter | Number of requests processed |

**Use for:** Network bandwidth monitoring, traffic patterns

---

### 4. **Database Statistics**
Per-database storage and collection info.

| Metric | Description | Label: database |
|--------|-------------|-----------------|
| `mongodb_dbstats_collections` | Number of collections | `cns_apps` |
| `mongodb_dbstats_dataSize` | Total data size in bytes | `cns_apps` |
| `mongodb_dbstats_indexSize` | Total index size in bytes | `cns_apps` |
| `mongodb_dbstats_objects` | Total number of documents | `cns_apps` |
| `mongodb_dbstats_avgObjSize` | Average object size in bytes | `cns_apps` |
| `mongodb_dbstats_storageSize` | Storage allocated | `cns_apps` |

---

## 📈 PERFORMANCE METRICS

### 5. **Operation Counters**
Track database operations by type.

| Metric | Description |
|--------|-------------|
| `mongodb_ss_opcounters_total{legacy_op_type="insert"}` | Total insert operations |
| `mongodb_ss_opcounters_total{legacy_op_type="query"}` | Total query operations |
| `mongodb_ss_opcounters_total{legacy_op_type="update"}` | Total update operations |
| `mongodb_ss_opcounters_total{legacy_op_type="delete"}` | Total delete operations |
| `mongodb_ss_opcounters_total{legacy_op_type="getmore"}` | Total getmore operations |
| `mongodb_ss_opcounters_total{legacy_op_type="command"}` | Total commands executed |

**Use for:** Operations per second (use rate() in queries)

---

### 6. **Latency Statistics** (Per Collection)
Measure query and write performance.

| Metric | Labels | Description |
|--------|--------|-------------|
| `mongodb_collstats_latencyStats_reads_ops` | collection, database | Number of read operations |
| `mongodb_collstats_latencyStats_reads_latency` | collection, database | Total read latency (microseconds) |
| `mongodb_collstats_latencyStats_writes_ops` | collection, database | Number of write operations |
| `mongodb_collstats_latencyStats_writes_latency` | collection, database | Total write latency (microseconds) |
| `mongodb_collstats_latencyStats_commands_ops` | collection, database | Number of commands |
| `mongodb_collstats_latencyStats_commands_latency` | collection, database | Total command latency |

**Calculate Avg Latency:** `latency / ops` = average latency per operation

---

### 7. **Collection Storage Stats**
Per-collection storage metrics.

| Metric | Description |
|--------|-------------|
| `mongodb_collstats_storageStats_count` | Document count in collection |
| `mongodb_collstats_storageStats_size` | Total size of collection data |
| `mongodb_collstats_storageStats_storageSize` | Storage allocated for collection |
| `mongodb_collstats_storageStats_totalIndexSize` | Size of all indexes |
| `mongodb_collstats_storageStats_nindexes` | Number of indexes |
| `mongodb_collstats_storageStats_avgObjSize` | Average document size |

---

## 🚀 WIREDTIGER STORAGE ENGINE METRICS

### 8. **WiredTiger Cache** (Critical for Performance!)
Monitor storage engine cache utilization.

| Metric | Description |
|--------|-------------|
| `mongodb_ss_wt_cache_bytes_currently_in_the_cache` | Current cache size |
| `mongodb_ss_wt_cache_maximum_bytes_configured` | Max cache size configured |
| `mongodb_ss_wt_cache_tracked_dirty_bytes_in_the_cache` | Dirty data pending write |
| `mongodb_ss_wt_cache_pages_evicted_by_application_threads` | Cache evictions (higher = more pressure) |
| `mongodb_ss_wt_cache_pages_read_into_cache` | Pages read from disk |
| `mongodb_ss_wt_cache_pages_written_from_cache` | Pages written to disk |

**Alert if:**
- Cache usage > 95% of maximum
- High eviction rate
- High dirty bytes

---

### 9. **WiredTiger Transactions**
Monitor transaction performance.

| Metric | Description |
|--------|-------------|
| `mongodb_ss_wt_transaction_transactions_read_tickets_available` | Read tickets available |
| `mongodb_ss_wt_transaction_transactions_write_tickets_available` | Write tickets available |
| `mongodb_ss_wt_transaction_transaction_checkpoint_currently_running` | Checkpoint in progress |

---

## 🔍 ADDITIONAL USEFUL METRICS

### 10. **Index Performance**
| Metric | Description |
|--------|-------------|
| `mongodb_indexstats_accesses_ops` | Index access count |

### 11. **System Metrics**
| Metric | Description |
|--------|-------------|
| `mongodb_sys_memory_MemTotal_kb` | Total system memory |
| `mongodb_sys_memory_MemFree_kb` | Free system memory |
| `mongodb_sys_memory_MemAvailable_kb` | Available memory |
| `mongodb_sys_cpu_*` | CPU usage metrics |

### 12. **Slow Queries**
| Metric | Description |
|--------|-------------|
| `mongodb_profile_slow_query_count` | Count of slow queries |

### 13. **Asserts** (Errors)
| Metric | Description |
|--------|-------------|
| `mongodb_ss_asserts{assert_type="regular"}` | Regular assertions |
| `mongodb_ss_asserts{assert_type="warning"}` | Warning assertions |
| `mongodb_ss_asserts{assert_type="msg"}` | Message assertions |
| `mongodb_ss_asserts{assert_type="user"}` | User assertions |

**Alert if:** Any assert type is increasing

---

## 📊 Example Kibana/Elasticsearch Queries

### Query for Operations Per Second
```
rate(mongodb_ss_opcounters_total[1m])
```

### Query for Average Read Latency
```
mongodb_collstats_latencyStats_reads_latency / mongodb_collstats_latencyStats_reads_ops
```

### Query for Cache Hit Ratio
```
(mongodb_ss_wt_cache_bytes_currently_in_the_cache / mongodb_ss_wt_cache_maximum_bytes_configured) * 100
```

### Query for Connection Usage %
```
(mongodb_ss_connections{conn_type="current"} /
 (mongodb_ss_connections{conn_type="current"} + mongodb_ss_connections{conn_type="available"})) * 100
```

---

## 🎯 Recommended Alerts

1. **Connection Pool Exhaustion:** `available < 100`
2. **High Memory Usage:** `mem_resident > 80% of system RAM`
3. **Cache Pressure:** `cache usage > 95%`
4. **Slow Queries:** `slow_query_count increasing`
5. **Asserts:** `any assert type > 0 and increasing`
6. **Rejected Connections:** `rejected > 0`

---

## 📍 Where to Find These in Elasticsearch

**Index Pattern:** `metrics-*`

**Filter by:**
- `service: mongodb`
- `environment: development` (from your OTEL config labels)

**Common Fields:**
- `database`: Database name (e.g., "cns_apps")
- `collection`: Collection name (e.g., "test_metrics")
- `cl_role`: Cluster role (empty for standalone)
- `rs_state`: Replica set state (0 = standalone)

---

Generated: 2025-11-15
Source: MongoDB Prometheus Exporter v0.40 via EDOT Collector
