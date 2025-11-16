#!/bin/bash
# Traffic Simulation Script for EDOT PHP Testing
# Generates realistic application traffic to test observability

BASE_URL="http://localhost:8000"
REQUESTS=0

echo "🚀 Starting traffic simulation..."
echo "=================================="
echo ""

# Function to make request and count
make_request() {
    local url=$1
    local desc=$2
    REQUESTS=$((REQUESTS + 1))
    echo "[$REQUESTS] $desc"
    curl -s -o /dev/null -w "Status: %{http_code} | Time: %{time_total}s\n" "$url"
}

# 1. Health Checks
echo "🏥 Health Checks..."
for i in {1..5}; do
    make_request "$BASE_URL/api/health" "Health check #$i"
    sleep 0.2
done
echo ""

# 2. Database Tests - PostgreSQL
echo "🐘 PostgreSQL Database Tests..."
for i in {1..3}; do
    make_request "$BASE_URL/api/database/pgsql/test" "PostgreSQL test #$i"
    sleep 0.3
done
echo ""

# 3. Database Tests - MongoDB
echo "🍃 MongoDB Database Tests..."
for i in {1..3}; do
    make_request "$BASE_URL/api/database/mongodb/test" "MongoDB test #$i"
    sleep 0.3
done
echo ""

# 4. Cache Operations
echo "💾 Cache Tests..."
make_request "$BASE_URL/api/cache/test" "Cache GET test"
sleep 0.2
curl -s -o /dev/null -w "Status: %{http_code} | Time: %{time_total}s\n" \
    -X POST "$BASE_URL/api/cache/test" \
    && echo "[$((++REQUESTS))] Cache POST test"
sleep 0.2
echo ""

# 5. Home Page Access
echo "🏠 Home Page..."
for i in {1..3}; do
    make_request "$BASE_URL/" "Home page load #$i"
    sleep 0.5
done
echo ""

# 6. Admin Dashboard (may require auth, but will generate traces)
echo "👤 Admin Pages..."
make_request "$BASE_URL/admin" "Admin dashboard"
sleep 0.3
make_request "$BASE_URL/admin/tools" "Tools list"
sleep 0.3
make_request "$BASE_URL/admin/network-devices" "Network devices"
sleep 0.3
make_request "$BASE_URL/admin/reports" "Reports"
sleep 0.3
echo ""

# 7. Simulate concurrent load
echo "⚡ Concurrent Load Test (10 parallel requests)..."
for i in {1..10}; do
    make_request "$BASE_URL/api/health" "Concurrent request #$i" &
done
wait
echo ""

# 8. Error simulation (404s to test error tracking)
echo "❌ Error Simulation..."
make_request "$BASE_URL/api/nonexistent" "404 error test"
make_request "$BASE_URL/admin/fake-page" "Another 404 test"
echo ""

# 9. Rapid sequential requests (simulate real user)
echo "🔄 Sequential User Session..."
make_request "$BASE_URL/" "User lands on homepage"
sleep 1
make_request "$BASE_URL/api/health" "User checks system health"
sleep 0.5
make_request "$BASE_URL/admin" "User navigates to admin"
sleep 0.7
make_request "$BASE_URL/api/database/pgsql/test" "User triggers DB query"
sleep 0.5
make_request "$BASE_URL/api/cache/test" "User accesses cached data"
echo ""

# 10. Final burst
echo "💥 Final Burst (20 requests)..."
for i in {1..20}; do
    endpoints=(
        "/api/health"
        "/api/database/pgsql/test"
        "/api/database/mongodb/test"
        "/api/cache/test"
        "/"
    )
    endpoint=${endpoints[$RANDOM % ${#endpoints[@]}]}
    make_request "$BASE_URL$endpoint" "Burst request #$i" &

    # Stagger the requests slightly
    if [ $((i % 5)) -eq 0 ]; then
        sleep 0.1
    fi
done
wait
echo ""

echo "=================================="
echo "✅ Traffic simulation complete!"
echo "Total requests: $REQUESTS"
echo ""
echo "📊 Check your Elastic Cloud for:"
echo "  - Application traces in APM"
echo "  - Logs in Discover/Logs"
echo "  - Metrics in Infrastructure"
echo "  - Service map showing dependencies"
echo ""
echo "🔍 Services to look for:"
echo "  - cns-apps-web"
echo "  - cns-apps-queue"
echo "  - cns-apps-scheduler"
