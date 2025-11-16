<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

echo "Generating MongoDB activity...\n\n";

try {
    $mongodb = DB::connection('mongodb');

    // Test connection
    echo "Testing MongoDB connection...\n";
    $mongodb->getMongoDB()->listCollections();
    echo "✓ Connected to MongoDB\n\n";

    // Create a test collection and insert documents
    echo "Inserting test documents...\n";
    $collection = $mongodb->getCollection('test_metrics');

    $documents = [];
    for ($i = 0; $i < 100; $i++) {
        $documents[] = [
            'timestamp' => new MongoDB\BSON\UTCDateTime(),
            'metric_name' => 'cpu_usage',
            'value' => rand(10, 90),
            'host' => 'server-' . rand(1, 5),
            'iteration' => $i,
        ];
    }
    $collection->insertMany($documents);
    echo "✓ Inserted 100 documents\n";

    // Run some queries
    echo "\nRunning read queries...\n";
    for ($i = 0; $i < 50; $i++) {
        $collection->countDocuments([]);
        iterator_to_array($collection->find(['host' => 'server-1']));
        iterator_to_array($collection->find([], ['limit' => 10]));
    }
    echo "✓ Executed 150 read operations\n";

    // Run some updates
    echo "\nRunning update operations...\n";
    for ($i = 0; $i < 20; $i++) {
        $collection->updateMany(
            ['host' => 'server-1'],
            ['$set' => ['updated_at' => new MongoDB\BSON\UTCDateTime()]]
        );
    }
    echo "✓ Executed 20 update operations\n";

    // Run some aggregations
    echo "\nRunning aggregation queries...\n";
    for ($i = 0; $i < 10; $i++) {
        iterator_to_array($collection->aggregate([
            ['$group' => [
                '_id' => '$host',
                'avg_value' => ['$avg' => '$value'],
                'count' => ['$sum' => 1]
            ]]
        ]));
    }
    echo "✓ Executed 10 aggregation queries\n";

    // Get collection stats
    echo "\nCollection statistics:\n";
    $stats = $mongodb->getMongoDB()->command(['collStats' => 'test_metrics'])->toArray()[0];
    echo "- Document count: " . $stats->count . "\n";
    echo "- Storage size: " . number_format($stats->storageSize) . " bytes\n";
    echo "- Index count: " . $stats->nindexes . "\n";

    echo "\n✓ MongoDB activity generated successfully!\n";
    echo "Check your Elastic dashboard for metrics.\n";

} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    exit(1);
}
