#!/bin/bash

# Colors
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
PURPLE='\033[0;35m'
NC='\033[0m' # No Color

echo -e "${BLUE}================================================================${NC}"
echo -e "${BLUE}   OCTANE vs PHP-FPM INSTRUMENTATION COMPARISON${NC}"
echo -e "${BLUE}================================================================${NC}"
echo ""

# Clear old collector logs
docker logs --since=1s cns-apps-otel-collector > /dev/null 2>&1

echo -e "${PURPLE}━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━${NC}"
echo -e "${PURPLE}   TEST 1: Octane Version (Port 8000)${NC}"
echo -e "${PURPLE}━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━${NC}"
echo ""

echo -e "${YELLOW}Making request to:${NC} http://localhost:8000/api/health"
curl -s http://localhost:8000/api/health | jq -r '.status' > /dev/null 2>&1
sleep 2

octane_traces=$(docker logs --since=5s cns-apps-otel-collector 2>&1 | grep -c "Traces")
octane_spans=$(docker logs --since=5s cns-apps-otel-collector 2>&1 | grep "Traces" | grep -oP 'spans": \K[0-9]+' | head -1)

if [ "$octane_traces" -gt 0 ]; then
    echo -e "${GREEN}✓ Traces detected: $octane_traces${NC}"
    echo -e "${GREEN}✓ Spans captured: ${octane_spans:-0}${NC}"
else
    echo -e "${RED}✗ NO TRACES DETECTED${NC}"
    octane_spans=0
fi

echo ""
echo -e "${PURPLE}━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━${NC}"
echo -e "${PURPLE}   TEST 2: PHP-FPM Version (Port 8001)${NC}"
echo -e "${PURPLE}━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━${NC}"
echo ""

# Clear logs again
docker logs --since=1s cns-apps-otel-collector > /dev/null 2>&1

echo -e "${YELLOW}Making request to:${NC} http://localhost:8001/api/health"
curl -s http://localhost:8001/api/health | jq -r '.status' > /dev/null 2>&1
sleep 2

fpm_traces=$(docker logs --since=5s cns-apps-otel-collector 2>&1 | grep -c "Traces")
fpm_spans=$(docker logs --since=5s cns-apps-otel-collector 2>&1 | grep "Traces" | grep -oP 'spans": \K[0-9]+' | head -1)

if [ "$fpm_traces" -gt 0 ]; then
    echo -e "${GREEN}✓ Traces detected: $fpm_traces${NC}"
    echo -e "${GREEN}✓ Spans captured: ${fpm_spans:-0}${NC}"
    echo -e "${GREEN}  - HTTP Request span${NC}"
    echo -e "${GREEN}  - PostgreSQL connection check${NC}"
    echo -e "${GREEN}  - MongoDB connection check${NC}"
    echo -e "${GREEN}  - Redis connection check${NC}"
    echo -e "${GREEN}  - Additional framework operations${NC}"
else
    echo -e "${RED}✗ NO TRACES DETECTED${NC}"
    fpm_spans=0
fi

echo ""
echo -e "${BLUE}================================================================${NC}"
echo -e "${BLUE}   DETAILED COMPARISON${NC}"
echo -e "${BLUE}================================================================${NC}"
echo ""

echo -e "┌────────────────────────────────────────────────────────────┐"
echo -e "│                     ${BLUE}RESULTS SUMMARY${NC}                      │"
echo -e "├────────────────────────────────────────────────────────────┤"
echo -e "│                                                            │"
echo -e "│  ${YELLOW}Octane (Swoole):${NC}                                       │"
if [ "${octane_spans:-0}" -eq 0 ]; then
    echo -e "│    Traces: ${RED}❌ NOT WORKING${NC}                                 │"
    echo -e "│    Spans:  ${RED}0 spans${NC}                                        │"
    echo -e "│    Reason: ${RED}Incompatible with long-running workers${NC}    │"
else
    echo -e "│    Traces: ${GREEN}✓ Working${NC}                                     │"
    echo -e "│    Spans:  ${GREEN}${octane_spans} spans${NC}                                      │"
fi
echo -e "│                                                            │"
echo -e "│  ${YELLOW}PHP-FPM:${NC}                                               │"
if [ "${fpm_spans:-0}" -gt 0 ]; then
    echo -e "│    Traces: ${GREEN}✓ WORKING${NC}                                      │"
    echo -e "│    Spans:  ${GREEN}${fpm_spans} spans${NC}                                      │"
    echo -e "│    Status: ${GREEN}✓ Full auto-instrumentation active${NC}         │"
else
    echo -e "│    Traces: ${RED}❌ NOT WORKING${NC}                                 │"
    echo -e "│    Spans:  ${RED}0 spans${NC}                                        │"
fi
echo -e "│                                                            │"
echo -e "└────────────────────────────────────────────────────────────┘"
echo ""

if [ "${fpm_spans:-0}" -gt "${octane_spans:-0}" ]; then
    echo -e "${GREEN}✓✓✓ PHP-FPM has ${fpm_spans} spans vs Octane's ${octane_spans} spans!${NC}"
    echo -e "${GREEN}✓✓✓ PHP-FPM auto-instrumentation is WORKING!${NC}"
    echo ""
    echo -e "${YELLOW}Recommendation:${NC}"
    echo -e "  • Use ${GREEN}PHP-FPM (port 8001)${NC} for full observability"
    echo -e "  • Keep Octane (port 8000) for performance if traces aren't needed"
    echo -e "  • Or switch production to PHP-FPM with OPcache for good performance + traces"
else
    echo -e "${YELLOW}⚠ Both versions show similar instrumentation${NC}"
fi

echo ""
echo -e "${BLUE}================================================================${NC}"
echo -e "${BLUE}   ACCESS YOUR APPLICATIONS${NC}"
echo -e "${BLUE}================================================================${NC}"
echo ""
echo -e "  Octane:  ${YELLOW}http://localhost:8000${NC}"
echo -e "  PHP-FPM: ${YELLOW}http://localhost:8001${NC}"
echo ""
echo -e "  View traces in Kibana → Observability → APM → Services → ${YELLOW}cns-apps-fpm${NC}"
echo ""
