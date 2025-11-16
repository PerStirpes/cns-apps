<?php

require __DIR__ . '/vendor/autoload.php';

use GuzzleHttp\Client;
use Http\Adapter\Guzzle7\Client as GuzzleAdapter;
use GuzzleHttp\Psr7\HttpFactory;
use OpenTelemetry\SDK\Common\Export\Http\PsrTransport;

echo "=== Testing Guzzle HTTP Transport ===" . PHP_EOL;

$endpoint = 'http://edot-collector-gateway:4318/v1/traces';
$httpClient = new GuzzleAdapter(new Client([
    'timeout' => 30,
    'connect_timeout' => 10,
    'http_errors' => false,
    'on_stats' => function ($stats) {
        echo '!!! HTTP REQUEST SENT !!!' . PHP_EOL;
        echo 'URL: ' . $stats->getEffectiveUri() . PHP_EOL;
        echo 'Status: ' . ($stats->hasResponse() ? $stats->getResponse()->getStatusCode() : 'no_response') . PHP_EOL;
    },
]));

echo "Created Guzzle client" . PHP_EOL;

// Try to send a direct HTTP request
try {
    $httpFactory = new HttpFactory();
    $request = $httpFactory->createRequest('POST', $endpoint);
    echo "Created PSR-7 request" . PHP_EOL;

    $response = $httpClient->sendRequest($request);
    echo 'Direct HTTP request worked! Status: ' . $response->getStatusCode() . PHP_EOL;
} catch (\Exception $e) {
    echo 'Error: ' . $e->getMessage() . PHP_EOL;
}

echo "\n=== Test Complete ===" . PHP_EOL;
