<?php
// Simple test script to verify EDOT PHP tracing
echo "Testing EDOT PHP tracing...\n";
echo "Extension loaded: " . (extension_loaded('elastic_otel') ? 'YES' : 'NO') . "\n";
echo "Enabled: " . ini_get('elastic_otel.enabled') . "\n";
echo "Endpoint: " . getenv('OTEL_EXPORTER_OTLP_ENDPOINT') . "\n";

// Simulate some work that should generate a trace
sleep(1);

echo "Test complete. Check gateway collector for traces.\n";
