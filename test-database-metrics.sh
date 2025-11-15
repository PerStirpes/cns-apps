#!/bin/bash

# Colors
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
PURPLE='\033[0;35m'
NC='\033[0m' # No Color

echo -e "${BLUE}================================================================${NC}"
echo -e "${BLUE}   DATABASE METRICS COLLECTION TEST${NC}"
echo -e "${BLUE}================================================================${NC}"
echo ""

# Clear old logs
docker logs --since=1s cns-apps-otel-collector > /dev/null 2>&1

echo -e "${PURPLE}━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━${NC}"
echo -e "${PURPLE}   STEP 1: Generate Database Activity${NC}"
echo -e "${PURPLE}━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━${NC}"
echo ""

echo -e "${YELLOW}Making requests to generate database activity...${NC}"
curl -s http://localhost:8001/api/health > /dev/null
curl -s http://localhost:8001/api/toolbox/jobs > /dev/null
curl -s http://localhost:8001/admin > /dev/null
echo -e "${GREEN}✓ Generated web traffic${NC}"
echo ""

echo -e "${PURPLE}━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━${NC}"
echo -e "${PURPLE}   STEP 2: Wait for Metrics Collection (30s cycle)${NC}"
echo -e "${PURPLE}━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━${NC}"
echo ""
echo -e "${YELLOW}Waiting 35 seconds for collector to scrape metrics...${NC}"
sleep 35

echo -e "${PURPLE}━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━${NC}"
echo -e "${PURPLE}   STEP 3: Check PostgreSQL Metrics${NC}"
echo -e "${PURPLE}━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━${NC}"
echo ""

pg_metrics=$(docker logs --since=40s cns-apps-otel-collector 2>&1 | grep -i "postgresql" | wc -l | tr -d ' ')
pg_data=$(docker logs --since=40s cns-apps-otel-collector 2>&1 | grep "postgresql.backends" | head -1)

if [ "$pg_metrics" -gt 0 ]; then
    echo -e "${GREEN}✓ PostgreSQL metrics detected!${NC}"
    echo -e "${GREEN}  Found $pg_metrics references to PostgreSQL${NC}"
    if [ -n "$pg_data" ]; then
        echo -e "${GREEN}  Sample: $pg_data${NC}"
    fi
else
    echo -e "${RED}✗ No PostgreSQL metrics detected${NC}"
fi
echo ""

echo -e "${PURPLE}━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━${NC}"
echo -e "${PURPLE}   STEP 4: Check Redis Metrics${NC}"
echo -e "${PURPLE}━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━${NC}"
echo ""

redis_metrics=$(docker logs --since=40s cns-apps-otel-collector 2>&1 | grep -i "redis" | wc -l | tr -d ' ')
redis_data=$(docker logs --since=40s cns-apps-otel-collector 2>&1 | grep "redis.commands" | head -1)

if [ "$redis_metrics" -gt 0 ]; then
    echo -e "${GREEN}✓ Redis metrics detected!${NC}"
    echo -e "${GREEN}  Found $redis_metrics references to Redis${NC}"
    if [ -n "$redis_data" ]; then
        echo -e "${GREEN}  Sample: $redis_data${NC}"
    fi
else
    echo -e "${RED}✗ No Redis metrics detected${NC}"
fi
echo ""

echo -e "${PURPLE}━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━${NC}"
echo -e "${PURPLE}   STEP 5: Check Metrics Export${NC}"
echo -e "${PURPLE}━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━${NC}"
echo ""

metrics_exported=$(docker logs --since=40s cns-apps-otel-collector 2>&1 | grep "Metrics" | tail -3)

if [ -n "$metrics_exported" ]; then
    echo -e "${GREEN}✓ Metrics being exported:${NC}"
    echo "$metrics_exported" | while read line; do
        echo -e "${GREEN}  $line${NC}"
    done
else
    echo -e "${RED}✗ No metrics exports detected${NC}"
fi
echo ""

echo -e "${BLUE}================================================================${NC}"
echo -e "${BLUE}   DETAILED METRICS BREAKDOWN${NC}"
echo -e "${BLUE}================================================================${NC}"
echo ""

# Get recent metrics info
recent_metrics=$(docker logs --since=40s cns-apps-otel-collector 2>&1 | grep "Metrics" | tail -1)

if [ -n "$recent_metrics" ]; then
    echo -e "${YELLOW}Latest Metrics Export:${NC}"
    echo "$recent_metrics"
    echo ""

    # Extract metrics count
    metrics_count=$(echo "$recent_metrics" | grep -o '"metrics":[0-9]*' | cut -d: -f2)
    data_points=$(echo "$recent_metrics" | grep -o '"data points":[0-9]*' | cut -d: -f2)

    if [ -n "$metrics_count" ]; then
        echo -e "${GREEN}Total Metrics Types: $metrics_count${NC}"
        echo -e "${GREEN}Total Data Points: $data_points${NC}"
    fi
fi
echo ""

echo -e "${BLUE}================================================================${NC}"
echo -e "${BLUE}   SAMPLE METRICS (from debug exporter)${NC}"
echo -e "${BLUE}================================================================${NC}"
echo ""

echo -e "${YELLOW}PostgreSQL Metrics:${NC}"
docker logs --since=40s cns-apps-otel-collector 2>&1 | grep "postgresql\." | head -5
echo ""

echo -e "${YELLOW}Redis Metrics:${NC}"
docker logs --since=40s cns-apps-otel-collector 2>&1 | grep "redis\." | head -5
echo ""

echo -e "${BLUE}================================================================${NC}"
echo -e "${BLUE}   VERIFY IN KIBANA${NC}"
echo -e "${BLUE}================================================================${NC}"
echo ""
echo -e "${GREEN}1. Log into Kibana:${NC}"
echo -e "   ${YELLOW}https://capstone.es.us-east-1.aws.found.io${NC}"
echo ""
echo -e "${GREEN}2. Go to Metrics Explorer:${NC}"
echo -e "   ${YELLOW}Kibana → Observability → Infrastructure → Metrics Explorer${NC}"
echo ""
echo -e "${GREEN}3. Search for PostgreSQL metrics:${NC}"
echo -e "   • postgresql.backends"
echo -e "   • postgresql.database.count"
echo -e "   • postgresql.commits"
echo -e "   • postgresql.db_size"
echo -e "   • postgresql.rows"
echo ""
echo -e "${GREEN}4. Search for Redis metrics:${NC}"
echo -e "   • redis.commands"
echo -e "   • redis.commands.processed"
echo -e "   • redis.cpu.time"
echo -e "   • redis.keys.expired"
echo -e "   • redis.memory.used"
echo ""
echo -e "${GREEN}5. Alternative - Discover:${NC}"
echo -e "   ${YELLOW}Kibana → Discover${NC}"
echo -e "   Create data view: ${YELLOW}metrics-*${NC}"
echo -e "   Filter: ${YELLOW}metricset.name: postgresql OR redis${NC}"
echo ""

echo -e "${BLUE}================================================================${NC}"
echo -e "${BLUE}   CHECK COLLECTOR STATUS${NC}"
echo -e "${BLUE}================================================================${NC}"
echo ""

collector_status=$(docker ps --filter name=cns-apps-otel-collector --format "{{.Status}}")
echo -e "Collector Status: ${GREEN}$collector_status${NC}"
echo ""

# Check for any errors
errors=$(docker logs --since=60s cns-apps-otel-collector 2>&1 | grep -i "error" | grep -v "obs_metrics" | wc -l | tr -d ' ')
if [ "$errors" -gt 0 ]; then
    echo -e "${RED}⚠ Found $errors errors in collector logs${NC}"
    echo -e "${YELLOW}Recent errors:${NC}"
    docker logs --since=60s cns-apps-otel-collector 2>&1 | grep -i "error" | grep -v "obs_metrics" | tail -3
else
    echo -e "${GREEN}✓ No errors in collector logs${NC}"
fi
echo ""

echo -e "${BLUE}================================================================${NC}"
echo -e "${BLUE}   TEST COMPLETE${NC}"
echo -e "${BLUE}================================================================${NC}"
echo ""
