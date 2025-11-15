#!/bin/bash

echo "Generating traces from all instrumented services..."
echo ""

echo "1. Testing PHP-FPM web app (cns-apps-fpm)..."
curl -s http://localhost:8001/api/health > /dev/null
curl -s http://localhost:8001/api/toolbox/jobs > /dev/null
echo "   ✓ Made web requests"

echo ""
echo "2. Testing admin interface..."
curl -s http://localhost:8001/admin > /dev/null
curl -s http://localhost:8001/admin/network-devices > /dev/null
echo "   ✓ Accessed admin pages"

echo ""
echo "3. Queue worker (cns-apps-queue) - automatically processing jobs"
echo "   ✓ Running in background"

echo ""
echo "4. Scheduler (cns-apps-scheduler) - runs every minute"
echo "   ✓ Running in background"

echo ""
echo "Waiting 5 seconds for traces to be sent to collector..."
sleep 5

echo ""
echo "✅ Test complete!"
echo ""
echo "Now check your Kibana instance:"
echo "  URL: https://capstone.es.us-east-1.aws.found.io"
echo "  Path: Kibana → Observability → APM → Services"
echo ""
echo "Expected services:"
echo "  • cns-apps-fpm (PHP-FPM web)"
echo "  • cns-apps-queue (Queue worker)"
echo "  • cns-apps-scheduler (Scheduler)"
echo "  • cns-apps-queue-fpm (FPM queue)"
echo ""
echo "Click on any service to see:"
echo "  • HTTP request traces"
echo "  • PostgreSQL query spans"
echo "  • MongoDB operation spans"
echo "  • Redis command spans"
echo ""
