<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\DataToolboxJob;

class DataToolboxJobSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Clear existing jobs
        DataToolboxJob::truncate();

        $jobs = [
            // PostgreSQL Jobs
            [
                'name' => 'Fetch All Cisco Devices',
                'description' => 'Retrieves all Cisco network devices from PostgreSQL',
                'type' => 'postgres',
                'query' => "SELECT * FROM network_devices WHERE manufacturer = 'cisco' ORDER BY hostname",
                'collection' => null,
                'mongodb_filter' => null,
                'cron_expression' => '*/15 * * * *', // Every 15 minutes
                'is_active' => true,
            ],
            [
                'name' => 'Fetch Palo Alto Firewalls',
                'description' => 'Retrieves all Palo Alto firewall devices from PostgreSQL',
                'type' => 'postgres',
                'query' => "SELECT * FROM network_devices WHERE manufacturer = 'palo_alto' AND device_type = 'firewall' ORDER BY hostname",
                'collection' => null,
                'mongodb_filter' => null,
                'cron_expression' => '0 * * * *', // Every hour
                'is_active' => true,
            ],
            [
                'name' => 'Device Count by Manufacturer',
                'description' => 'Aggregates network device counts by manufacturer',
                'type' => 'postgres',
                'query' => "SELECT manufacturer, device_type, COUNT(*) as count FROM network_devices GROUP BY manufacturer, device_type ORDER BY manufacturer, device_type",
                'collection' => null,
                'mongodb_filter' => null,
                'cron_expression' => '0 0 * * *', // Daily at midnight
                'is_active' => true,
            ],
            [
                'name' => 'Active Switches Report',
                'description' => 'Lists all active switch devices with locations',
                'type' => 'postgres',
                'query' => "SELECT hostname, model, ip_address, location, firmware_version FROM network_devices WHERE device_type = 'switch' AND status = 'active' ORDER BY location, hostname",
                'collection' => null,
                'mongodb_filter' => null,
                'cron_expression' => '0 8 * * *', // Daily at 8 AM
                'is_active' => true,
            ],
            [
                'name' => 'Devices in Maintenance',
                'description' => 'Retrieves all devices currently in maintenance status',
                'type' => 'postgres',
                'query' => "SELECT hostname, device_type, manufacturer, model, location FROM network_devices WHERE status = 'maintenance' ORDER BY hostname",
                'collection' => null,
                'mongodb_filter' => null,
                'cron_expression' => '0 */6 * * *', // Every 6 hours
                'is_active' => true,
            ],

            // MongoDB Jobs
            [
                'name' => 'Fetch Juniper Devices from MongoDB',
                'description' => 'Retrieves all Juniper devices from MongoDB collection',
                'type' => 'mongodb',
                'query' => null,
                'collection' => 'network_devices',
                'mongodb_filter' => ['manufacturer' => 'juniper'],
                'cron_expression' => '*/30 * * * *', // Every 30 minutes
                'is_active' => true,
            ],
            [
                'name' => 'Fetch All Routers from MongoDB',
                'description' => 'Retrieves all router devices from MongoDB',
                'type' => 'mongodb',
                'query' => null,
                'collection' => 'network_devices',
                'mongodb_filter' => ['device_type' => 'router'],
                'cron_expression' => '0 */4 * * *', // Every 4 hours
                'is_active' => true,
            ],
            [
                'name' => 'Fetch ISE Nodes from MongoDB',
                'description' => 'Retrieves all Cisco ISE nodes from MongoDB',
                'type' => 'mongodb',
                'query' => null,
                'collection' => 'network_devices',
                'mongodb_filter' => ['device_type' => 'ise_node', 'manufacturer' => 'cisco'],
                'cron_expression' => '0 12 * * *', // Daily at noon
                'is_active' => true,
            ],
            [
                'name' => 'Fetch Active Devices from MongoDB',
                'description' => 'Retrieves all active devices from MongoDB',
                'type' => 'mongodb',
                'query' => null,
                'collection' => 'network_devices',
                'mongodb_filter' => ['status' => 'active'],
                'cron_expression' => '0 6 * * *', // Daily at 6 AM
                'is_active' => true,
            ],
            [
                'name' => 'Test Job (Inactive)',
                'description' => 'This is a test job that is currently inactive',
                'type' => 'postgres',
                'query' => "SELECT COUNT(*) as total_devices FROM network_devices",
                'collection' => null,
                'mongodb_filter' => null,
                'cron_expression' => '*/5 * * * *', // Every 5 minutes
                'is_active' => false, // Inactive for testing
            ],
        ];

        foreach ($jobs as $jobData) {
            DataToolboxJob::create($jobData);
        }

        $this->command->info('Created ' . count($jobs) . ' sample Data Toolbox jobs.');
    }
}
