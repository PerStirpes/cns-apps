#!/bin/bash

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

echo -e "${BLUE}========================================${NC}"
echo -e "${BLUE}EDOT PHP Instrumentation Test Suite${NC}"
echo -e "${BLUE}========================================${NC}"
echo ""

# Base URL
BASE_URL="http://localhost:8000"

# Function to make request and check for traces
test_endpoint() {
    local name=$1
    local method=$2
    local endpoint=$3
    local data=$4

    echo -e "${YELLOW}Testing:${NC} $name"
    echo -e "${YELLOW}Endpoint:${NC} $method $endpoint"

    # Make the request
    if [ "$method" == "POST" ]; then
        response=$(curl -s -X POST -H "Content-Type: application/json" -d "$data" "$BASE_URL$endpoint")
    else
        response=$(curl -s "$BASE_URL$endpoint")
    fi

    # Check if request was successful
    if [ $? -eq 0 ]; then
        echo -e "${GREEN}✓ Request successful${NC}"
        echo "Response: ${response:0:200}..."
    else
        echo -e "${RED}✗ Request failed${NC}"
        return 1
    fi

    # Wait a moment for trace to be sent
    sleep 2

    # Check collector logs for traces
    trace_count=$(docker logs --since=5s cns-apps-otel-collector 2>&1 | grep -c "Traces")

    if [ "$trace_count" -gt 0 ]; then
        echo -e "${GREEN}✓ Trace detected ($trace_count spans)${NC}"
    else
        echo -e "${RED}✗ No trace detected${NC}"
    fi

    echo ""
}

echo -e "${BLUE}1. Testing Health Check (PostgreSQL + MongoDB + Redis)${NC}"
echo "---------------------------------------------------"
test_endpoint "Health Check" "GET" "/api/health"

echo -e "${BLUE}2. Testing Direct PostgreSQL Query${NC}"
echo "---------------------------------------------------"
test_endpoint "PostgreSQL Test" "GET" "/api/database/pgsql/test"

echo -e "${BLUE}3. Testing Direct MongoDB Query${NC}"
echo "---------------------------------------------------"
test_endpoint "MongoDB Test" "GET" "/api/database/mongodb/test"

echo -e "${BLUE}4. Testing Redis Cache Write${NC}"
echo "---------------------------------------------------"
test_endpoint "Cache Write" "POST" "/api/cache/test" '{"key":"test_trace","value":"testing_123","ttl":60}'

echo -e "${BLUE}5. Testing Redis Cache Read${NC}"
echo "---------------------------------------------------"
test_endpoint "Cache Read" "GET" "/api/cache/test?key=test_trace"

echo -e "${BLUE}6. Testing Data Toolbox Jobs List (PostgreSQL)${NC}"
echo "---------------------------------------------------"
test_endpoint "Toolbox Jobs List" "GET" "/api/toolbox/jobs"

echo -e "${BLUE}7. Testing Inventory Stats (PostgreSQL with GROUP BY)${NC}"
echo "---------------------------------------------------"
test_endpoint "Inventory Stats" "GET" "/api/inventory/stats"

echo -e "${BLUE}8. Testing Queue Dispatch${NC}"
echo "---------------------------------------------------"
test_endpoint "Queue Job Dispatch" "POST" "/api/queue/test" '{"message":"instrumentation test"}'

echo ""
echo -e "${BLUE}========================================${NC}"
echo -e "${BLUE}Checking Recent Collector Activity${NC}"
echo -e "${BLUE}========================================${NC}"
echo ""

# Get all traces from last 2 minutes
traces=$(docker logs --since=2m cns-apps-otel-collector 2>&1 | grep "Traces")

if [ -z "$traces" ]; then
    echo -e "${RED}WARNING: No traces received in the last 2 minutes!${NC}"
    echo ""
    echo "Possible issues:"
    echo "1. EDOT PHP not instrumenting with Octane/Swoole"
    echo "2. Auto-instrumentation not enabled"
    echo "3. Traces being filtered/sampled out"
else
    echo -e "${GREEN}Traces detected:${NC}"
    echo "$traces"
fi

echo ""
echo -e "${BLUE}========================================${NC}"
echo -e "${BLUE}Checking EDOT PHP Configuration${NC}"
echo -e "${BLUE}========================================${NC}"
echo ""

docker exec cns-apps-octane php --ri elastic_otel | grep -E "(enabled|ENDPOINT|SERVICE_NAME)"

echo ""
echo -e "${BLUE}========================================${NC}"
echo -e "${BLUE}Test Complete${NC}"
echo -e "${BLUE}========================================${NC}"
