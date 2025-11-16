#!/bin/bash

echo "PostgreSQL pg_stat_statements Setup Guide"
echo "=========================================="
echo ""
echo "Step 1: Find your postgresql.conf file"
echo "Common locations:"
echo "  - macOS (Homebrew): /usr/local/var/postgresql@<version>/postgresql.conf"
echo "  - macOS (Postgres.app): ~/Library/Application Support/Postgres/var-<version>/postgresql.conf"
echo "  - Linux: /etc/postgresql/<version>/main/postgresql.conf"
echo ""
echo "Step 2: Edit postgresql.conf and add this line:"
echo "  shared_preload_libraries = 'pg_stat_statements'"
echo ""
echo "Step 3: Restart PostgreSQL:"
echo "  macOS (Homebrew): brew services restart postgresql@<version>"
echo "  macOS (Postgres.app): Restart from GUI"
echo "  Linux: sudo systemctl restart postgresql"
echo ""
echo "Step 4: Create the extension (run this script again with 'install' argument)"
echo ""

if [ "$1" == "install" ]; then
    echo "Installing pg_stat_statements extension..."
    docker exec cns-apps-octane php artisan tinker --execute="
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_stat_statements;');
        echo 'Extension created successfully!' . PHP_EOL;
        \$result = DB::select('SELECT count(*) as cnt FROM pg_stat_statements');
        echo 'Found ' . \$result[0]->cnt . ' tracked queries' . PHP_EOL;
    "
fi
