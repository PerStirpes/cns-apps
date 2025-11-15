#!/bin/bash

# Colors
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m'

echo -e "${BLUE}================================================================${NC}"
echo -e "${BLUE}   VERIFY METRICS IN ELASTICSEARCH${NC}"
echo -e "${BLUE}================================================================${NC}"
echo ""

ELASTIC_ENDPOINT="https://capstone.es.us-east-1.aws.found.io"
API_KEY="OEZXNWhKb0JLaTkwUlM3eVJYcWo6N0liTDFPQ0RBZHNzZDJ3T3hjWDZudw=="

echo -e "${YELLOW}Checking for PostgreSQL metrics...${NC}"
curl -s -X GET "${ELASTIC_ENDPOINT}/_search" \
  -H "Authorization: ApiKey ${API_KEY}" \
  -H "Content-Type: application/json" \
  -d '{
    "size": 1,
    "query": {
      "bool": {
        "must": [
          { "wildcard": { "metrics.name": "postgresql*" } },
          { "range": { "@timestamp": { "gte": "now-10m" } } }
        ]
      }
    },
    "sort": [ { "@timestamp": "desc" } ]
  }' | jq -r '.hits.total.value // 0'

echo ""
echo -e "${YELLOW}Checking for Redis metrics...${NC}"
curl -s -X GET "${ELASTIC_ENDPOINT}/_search" \
  -H "Authorization: ApiKey ${API_KEY}" \
  -H "Content-Type: application/json" \
  -d '{
    "size": 1,
    "query": {
      "bool": {
        "must": [
          { "wildcard": { "metrics.name": "redis*" } },
          { "range": { "@timestamp": { "gte": "now-10m" } } }
        ]
      }
    },
    "sort": [ { "@timestamp": "desc" } ]
  }' | jq -r '.hits.total.value // 0'

echo ""
echo -e "${YELLOW}Checking all recent metrics indices...${NC}"
curl -s -X GET "${ELASTIC_ENDPOINT}/_cat/indices/metrics-*?v&h=index,docs.count&s=index:desc" \
  -H "Authorization: ApiKey ${API_KEY}" | head -10

echo ""
echo -e "${BLUE}================================================================${NC}"
echo -e "${BLUE}   ALTERNATIVE: Manual Verification in Kibana${NC}"
echo -e "${BLUE}================================================================${NC}"
echo ""
echo -e "${GREEN}1. Open Kibana:${NC}"
echo -e "   ${YELLOW}https://capstone.es.us-east-1.aws.found.io${NC}"
echo ""
echo -e "${GREEN}2. Go to Dev Tools (Console):${NC}"
echo -e "   ${YELLOW}Kibana → Management → Dev Tools${NC}"
echo ""
echo -e "${GREEN}3. Run this query to check for PostgreSQL metrics:${NC}"
echo -e "${YELLOW}"
cat << 'EOF'
GET metrics-*/_search
{
  "size": 10,
  "query": {
    "bool": {
      "must": [
        { "exists": { "field": "postgresql" } },
        { "range": { "@timestamp": { "gte": "now-1h" } } }
      ]
    }
  },
  "sort": [ { "@timestamp": "desc" } ]
}
EOF
echo -e "${NC}"
echo ""
echo -e "${GREEN}4. Run this query to check for Redis metrics:${NC}"
echo -e "${YELLOW}"
cat << 'EOF'
GET metrics-*/_search
{
  "size": 10,
  "query": {
    "bool": {
      "must": [
        { "exists": { "field": "redis" } },
        { "range": { "@timestamp": { "gte": "now-1h" } } }
      ]
    }
  },
  "sort": [ { "@timestamp": "desc" } ]
}
EOF
echo -e "${NC}"
echo ""
echo -e "${GREEN}5. Check what metrics are actually being stored:${NC}"
echo -e "${YELLOW}"
cat << 'EOF'
GET metrics-*/_search
{
  "size": 0,
  "query": {
    "range": { "@timestamp": { "gte": "now-1h" } }
  },
  "aggs": {
    "metric_names": {
      "terms": { "field": "metricset.name", "size": 50 }
    }
  }
}
EOF
echo -e "${NC}"
echo ""
