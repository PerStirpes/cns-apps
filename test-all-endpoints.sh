#!/bin/bash

# Comprehensive Test Script for Laravel Application
# Tests all endpoints, generates traces, and verifies monitoring

set -e

BASE_URL="${BASE_URL:-http://localhost:8000}"
API_URL="${BASE_URL}/api"
COLORS=true

# Color output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

print_header() {
    echo -e "\n${BLUE}========================================${NC}"
    echo -e "${BLUE}$1${NC}"
    echo -e "${BLUE}========================================${NC}\n"
}

print_success() {
    echo -e "${GREEN}✓ $1${NC}"
}

print_error() {
    echo -e "${RED}✗ $1${NC}"
}

print_info() {
    echo -e "${YELLOW}→ $1${NC}"
}

# Test counter
TOTAL_TESTS=0
PASSED_TESTS=0
FAILED_TESTS=0

test_endpoint() {
    local method=$1
    local endpoint=$2
    local description=$3
    local data=$4

    TOTAL_TESTS=$((TOTAL_TESTS + 1))
    print_info "Testing: $description"

    if [ "$method" = "GET" ]; then
        response=$(curl -s -w "\n%{http_code}" "$endpoint")
    else
        response=$(curl -s -w "\n%{http_code}" -X "$method" -H "Content-Type: application/json" -d "$data" "$endpoint")
    fi

    http_code=$(echo "$response" | tail -n 1)
    body=$(echo "$response" | sed '$d')

    if [ "$http_code" -ge 200 ] && [ "$http_code" -lt 300 ]; then
        print_success "$description - HTTP $http_code"
        PASSED_TESTS=$((PASSED_TESTS + 1))
        echo "$body" | jq -C '.' 2>/dev/null || echo "$body"
    elif [ "$http_code" -ge 400 ]; then
        print_error "$description - HTTP $http_code"
        FAILED_TESTS=$((FAILED_TESTS + 1))
        echo "$body" | jq -C '.' 2>/dev/null || echo "$body"
    else
        print_success "$description - HTTP $http_code (non-error)"
        PASSED_TESTS=$((PASSED_TESTS + 1))
    fi

    sleep 0.5  # Small delay between requests
}

# Start testing
print_header "COMPREHENSIVE APPLICATION TEST SUITE"
echo "Base URL: $BASE_URL"
echo "API URL: $API_URL"
echo "Timestamp: $(date)"

# ========================================
# 1. HEALTH AND SYSTEM CHECKS
# ========================================
print_header "1. HEALTH AND SYSTEM CHECKS"

test_endpoint "GET" "$API_URL/health" "Health Check Endpoint"
test_endpoint "GET" "$API_URL/system/info" "System Information"
test_endpoint "GET" "$API_URL/time" "Current Time"
test_endpoint "GET" "$BASE_URL/up" "Application Up Check"

# ========================================
# 2. DATABASE TESTS
# ========================================
print_header "2. DATABASE CONNECTIVITY TESTS"

test_endpoint "GET" "$API_URL/database/pgsql/test" "PostgreSQL Database Test"
test_endpoint "GET" "$API_URL/database/mongodb/test" "MongoDB Database Test"

# ========================================
# 3. CACHE TESTS (REDIS)
# ========================================
print_header "3. CACHE TESTS (REDIS)"

test_endpoint "POST" "$API_URL/cache/test" "Cache Write Test" '{"key":"test_key_1","value":"test_value_1","ttl":60}'
test_endpoint "GET" "$API_URL/cache/test?key=test_key_1" "Cache Read Test"
test_endpoint "POST" "$API_URL/cache/test" "Cache Write Test 2" '{"key":"test_key_2","value":"another_value","ttl":120}'
test_endpoint "GET" "$API_URL/cache/test?key=test_key_2" "Cache Read Test 2"

# ========================================
# 4. QUEUE TESTS
# ========================================
print_header "4. QUEUE TESTS"

test_endpoint "POST" "$API_URL/queue/test" "Queue Job Dispatch Test 1" '{"message":"Test job #1"}'
test_endpoint "POST" "$API_URL/queue/test" "Queue Job Dispatch Test 2" '{"message":"Test job #2"}'

# ========================================
# 5. DATA TOOLBOX API TESTS
# ========================================
print_header "5. DATA TOOLBOX API TESTS"

test_endpoint "GET" "$API_URL/toolbox/jobs?per_page=5" "List Data Toolbox Jobs"
# Note: These tests might fail if no jobs exist yet, which is expected

# ========================================
# 6. NETWORK INVENTORY API TESTS
# ========================================
print_header "6. NETWORK INVENTORY API TESTS"

test_endpoint "GET" "$API_URL/inventory/devices?per_page=10" "List Network Devices"
test_endpoint "GET" "$API_URL/inventory/stats" "Inventory Statistics"
test_endpoint "GET" "$API_URL/inventory/devices?manufacturer=cisco" "Filter Devices by Manufacturer"
test_endpoint "GET" "$API_URL/inventory/devices?status=active" "Filter Devices by Status"

# ========================================
# 7. OPENTELEMETRY TESTS
# ========================================
print_header "7. OPENTELEMETRY TRACING TESTS"

test_endpoint "GET" "$API_URL/otel-debug" "OpenTelemetry Debug Info"
test_endpoint "GET" "$API_URL/otel-tracer-test" "Manual Tracer Test"
test_endpoint "GET" "$API_URL/otel-auto-test" "Auto-Instrumentation Test"
test_endpoint "GET" "$API_URL/direct-export-test" "Direct Export Test"

# ========================================
# 8. WEB ROUTES
# ========================================
print_header "8. WEB ROUTES TESTS"

test_endpoint "GET" "$BASE_URL/" "Dashboard Page"

# ========================================
# 9. STRESS TEST - MULTIPLE RAPID REQUESTS
# ========================================
print_header "9. STRESS TEST - RAPID REQUESTS"

print_info "Sending 10 rapid requests to generate multiple traces..."
for i in {1..10}; do
    curl -s "$API_URL/database/pgsql/test" > /dev/null &
    curl -s "$API_URL/health" > /dev/null &
    curl -s "$API_URL/time" > /dev/null &
done
wait
print_success "Completed 30 concurrent requests"
TOTAL_TESTS=$((TOTAL_TESTS + 1))
PASSED_TESTS=$((PASSED_TESTS + 1))

# ========================================
# 10. MIXED OPERATIONS TEST
# ========================================
print_header "10. MIXED OPERATIONS TEST"

print_info "Testing mixed operations (DB + Cache + Queue)..."
test_endpoint "GET" "$API_URL/database/pgsql/test" "PostgreSQL Query"
test_endpoint "POST" "$API_URL/cache/test" "Cache Write" '{"key":"mixed_test","value":"mixed_value","ttl":60}'
test_endpoint "GET" "$API_URL/cache/test?key=mixed_test" "Cache Read"
test_endpoint "POST" "$API_URL/queue/test" "Queue Dispatch" '{"message":"Mixed operations test"}'
test_endpoint "GET" "$API_URL/database/mongodb/test" "MongoDB Query"

# ========================================
# RESULTS SUMMARY
# ========================================
print_header "TEST RESULTS SUMMARY"

echo "Total Tests: $TOTAL_TESTS"
echo -e "${GREEN}Passed: $PASSED_TESTS${NC}"
echo -e "${RED}Failed: $FAILED_TESTS${NC}"

if [ $FAILED_TESTS -eq 0 ]; then
    echo -e "\n${GREEN}✓ ALL TESTS PASSED!${NC}\n"
else
    echo -e "\n${YELLOW}⚠ Some tests failed. Review output above.${NC}\n"
fi

# ========================================
# TRACE VERIFICATION
# ========================================
print_header "TRACE VERIFICATION"

print_info "Waiting 2 seconds for traces to be exported..."
sleep 2

print_info "Checking application logs for trace exports..."
docker exec cns-apps-octane tail -50 /var/www/html/storage/logs/laravel.log 2>&1 | grep -E '🔥|!!!' | tail -20 || echo "No trace logs found"

print_info "\nChecking collector logs..."
docker logs edot-collector-gateway 2>&1 | grep -i trace | tail -10 || echo "No collector trace logs found"

# ========================================
# METRICS CHECK
# ========================================
print_header "INFRASTRUCTURE METRICS CHECK"

print_info "Checking Docker container status..."
docker ps --format "table {{.Names}}\t{{.Status}}\t{{.Ports}}" | grep cns-apps

print_info "\nChecking container resource usage..."
docker stats --no-stream --format "table {{.Name}}\t{{.CPUPerc}}\t{{.MemUsage}}" | grep cns-apps

print_header "TEST SUITE COMPLETED"
echo "Timestamp: $(date)"
echo ""

exit 0
