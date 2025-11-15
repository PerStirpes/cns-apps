#!/bin/bash

API_KEY="OEZXNWhKb0JLaTkwUlM3eVJYcWo6N0liTDFPQ0RBZHNzZDJ3T3hjWDZudw=="
ENDPOINT="https://capstone.es.us-east-1.aws.found.io"

echo "=== Checking PostgreSQL Metrics Index ==="
curl -s -X GET "${ENDPOINT}/metrics-postgresqlreceiver.otel-*/_search" \
  -H "Authorization: ApiKey ${API_KEY}" \
  -H "Content-Type: application/json" \
  --data-binary '{
  "size": 1,
  "query": { "range": { "@timestamp": { "gte": "now-24h" } } },
  "sort": [ { "@timestamp": "desc" } ]
}' | jq -r '.hits.total.value, .hits.hits[0]._source | keys[]' | head -20

echo ""
echo "=== Sample PostgreSQL Document ==="
curl -s -X GET "${ENDPOINT}/metrics-postgresqlreceiver.otel-*/_search" \
  -H "Authorization: ApiKey ${API_KEY}" \
  -H "Content-Type: application/json" \
  --data-binary '{
  "size": 1,
  "query": { "range": { "@timestamp": { "gte": "now-1h" } } },
  "sort": [ { "@timestamp": "desc" } ]
}' | jq '.hits.hits[0]._source' | head -50

echo ""
echo "=== All Available Metric Names ==="
curl -s -X GET "${ENDPOINT}/metrics-*/_search" \
  -H "Authorization: ApiKey ${API_KEY}" \
  -H "Content-Type: application/json" \
  --data-binary '{
  "size": 0,
  "query": { "range": { "@timestamp": { "gte": "now-1h" } } },
  "aggs": {
    "indices": {
      "terms": { "field": "_index", "size": 20 }
    }
  }
}' | jq '.aggregations.indices.buckets[]'
