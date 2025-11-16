<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

echo "Generating database activity...\n\n";

// Get list of tables
echo "Fetching tables...\n";
$tables = DB::select("SELECT tablename FROM pg_tables WHERE schemaname = 'public' LIMIT 10");
echo "Tables in database:\n";
foreach ($tables as $table) {
    echo "- {$table->tablename}\n";
}

echo "\nGenerating test queries...\n";

// Generate some read queries
for ($i = 0; $i < 50; $i++) {
    DB::select("SELECT COUNT(*) FROM pg_stat_database WHERE datname = 'cns_apps'");
    DB::select("SELECT * FROM pg_stat_user_tables LIMIT 5");
    DB::select("SELECT * FROM pg_stat_activity WHERE datname = 'cns_apps'");
}

echo "Generated 150 read queries\n";

// Check database stats
$stats = DB::select("SELECT
    numbackends,
    xact_commit,
    xact_rollback,
    blks_read,
    blks_hit,
    tup_returned,
    tup_fetched,
    tup_inserted,
    tup_updated,
    tup_deleted
FROM pg_stat_database
WHERE datname = 'cns_apps'")[0];

echo "\nCurrent database statistics:\n";
echo "- Active connections: {$stats->numbackends}\n";
echo "- Transactions committed: {$stats->xact_commit}\n";
echo "- Transactions rolled back: {$stats->xact_rollback}\n";
echo "- Blocks read from disk: {$stats->blks_read}\n";
echo "- Blocks found in cache: {$stats->blks_hit}\n";
echo "- Rows returned: {$stats->tup_returned}\n";
echo "- Rows fetched: {$stats->tup_fetched}\n";
echo "- Rows inserted: {$stats->tup_inserted}\n";
echo "- Rows updated: {$stats->tup_updated}\n";
echo "- Rows deleted: {$stats->tup_deleted}\n";

echo "\nDatabase activity generated successfully!\n";
