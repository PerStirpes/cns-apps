<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\NetworkDevice;
use App\Models\NetworkDeviceMongo;
use Carbon\Carbon;

class NetworkDeviceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Clear existing data
        NetworkDevice::truncate();
        NetworkDeviceMongo::truncate();

        $devices = [];
        $locations = ['Building-A-Floor-1', 'Building-A-Floor-2', 'Building-B-Floor-1', 'Building-C-Floor-3', 'Data-Center-1', 'Data-Center-2', 'Branch-Office-NY', 'Branch-Office-LA', 'Remote-Site-1'];

        // Cisco Switches (20 devices)
        $ciscoSwitchModels = ['Catalyst 9300', 'Catalyst 9200', 'Catalyst 3850', 'Nexus 9000', 'Catalyst 9500'];
        for ($i = 1; $i <= 20; $i++) {
            $devices[] = $this->createDevice('switch', 'cisco', $ciscoSwitchModels[array_rand($ciscoSwitchModels)],
                "sw-cisco-{$i}", $locations[array_rand($locations)], $i);
        }

        // Cisco Routers (15 devices)
        $ciscoRouterModels = ['ISR 4451', 'ISR 4331', 'ASR 1001-X', 'ASR 9000', 'ISR 1100'];
        for ($i = 1; $i <= 15; $i++) {
            $devices[] = $this->createDevice('router', 'cisco', $ciscoRouterModels[array_rand($ciscoRouterModels)],
                "rtr-cisco-{$i}", $locations[array_rand($locations)], $i + 20);
        }

        // Cisco ISE Nodes (5 devices)
        for ($i = 1; $i <= 5; $i++) {
            $devices[] = $this->createDevice('ise_node', 'cisco', 'ISE 3.2',
                "ise-node-{$i}", $locations[array_rand($locations)], $i + 35, [
                    'role' => $i === 1 ? 'primary' : 'secondary',
                    'services' => ['policy', 'monitoring', 'profiling']
                ]);
        }

        // Juniper Mist Access Points (15 devices)
        $mistAPModels = ['AP43', 'AP45', 'AP33', 'AP63'];
        for ($i = 1; $i <= 15; $i++) {
            $devices[] = $this->createDevice('access_point', 'juniper', $mistAPModels[array_rand($mistAPModels)],
                "ap-mist-{$i}", $locations[array_rand($locations)], $i + 40, [
                    'cloud_managed' => true,
                    'wifi_standard' => 'WiFi 6',
                    'power_mode' => 'PoE+'
                ]);
        }

        // Juniper Switches (10 devices)
        $juniperSwitchModels = ['EX4300', 'EX4400', 'QFX5100', 'EX2300'];
        for ($i = 1; $i <= 10; $i++) {
            $devices[] = $this->createDevice('switch', 'juniper', $juniperSwitchModels[array_rand($juniperSwitchModels)],
                "sw-juniper-{$i}", $locations[array_rand($locations)], $i + 55);
        }

        // Juniper Routers (8 devices)
        $juniperRouterModels = ['MX204', 'MX480', 'ACX5048', 'MX10003'];
        for ($i = 1; $i <= 8; $i++) {
            $devices[] = $this->createDevice('router', 'juniper', $juniperRouterModels[array_rand($juniperRouterModels)],
                "rtr-juniper-{$i}", $locations[array_rand($locations)], $i + 65);
        }

        // Palo Alto Firewalls (12 devices)
        $paloAltoModels = ['PA-5220', 'PA-3220', 'PA-850', 'PA-440', 'PA-7080'];
        for ($i = 1; $i <= 12; $i++) {
            $devices[] = $this->createDevice('firewall', 'palo_alto', $paloAltoModels[array_rand($paloAltoModels)],
                "fw-palo-{$i}", $locations[array_rand($locations)], $i + 73, [
                    'ha_mode' => $i % 2 === 0 ? 'active' : 'passive',
                    'threat_prevention' => true,
                    'url_filtering' => true,
                    'wildfire' => true
                ]);
        }

        // Cisco UCS Blades (10 devices)
        for ($i = 1; $i <= 10; $i++) {
            $devices[] = $this->createDevice('blade', 'cisco', 'UCS B200 M5',
                "blade-cisco-{$i}", 'Data-Center-1', $i + 85, [
                    'chassis' => 'UCS-5108',
                    'slot' => $i,
                    'cpu' => 'Intel Xeon Gold 6140',
                    'memory_gb' => 384
                ]);
        }

        // Insert into PostgreSQL
        foreach ($devices as $device) {
            NetworkDevice::create($device);
        }

        // Insert into MongoDB (duplicate data for testing)
        foreach ($devices as $device) {
            NetworkDeviceMongo::create($device);
        }

        $this->command->info('Created ' . count($devices) . ' network devices in both PostgreSQL and MongoDB.');
    }

    /**
     * Create a device array with realistic data.
     */
    private function createDevice($type, $manufacturer, $model, $hostname, $location, $offset, $extraMetadata = [])
    {
        $firmwareVersions = [
            'cisco' => ['16.12.5', '17.3.4', '15.2.7E', '9.3.8', '17.6.1'],
            'juniper' => ['20.4R3', '21.2R1', '18.4R2', '19.1R3', '22.1R1'],
            'palo_alto' => ['10.2.3', '11.0.1', '9.1.12', '10.1.6', '11.1.0'],
        ];

        $statusOptions = ['active', 'active', 'active', 'active', 'maintenance', 'active', 'active'];
        $purchaseDate = Carbon::now()->subMonths(rand(12, 60));

        return [
            'device_type' => $type,
            'manufacturer' => $manufacturer,
            'model' => $model,
            'hostname' => $hostname,
            'ip_address' => '10.' . rand(1, 254) . '.' . rand(1, 254) . '.' . rand(1, 254),
            'serial_number' => strtoupper($manufacturer[0]) . strtoupper(substr($type, 0, 2)) . str_pad($offset, 8, '0', STR_PAD_LEFT),
            'firmware_version' => $firmwareVersions[$manufacturer][array_rand($firmwareVersions[$manufacturer])],
            'location' => $location,
            'status' => $statusOptions[array_rand($statusOptions)],
            'purchase_date' => $purchaseDate,
            'warranty_expiration' => $purchaseDate->copy()->addYears(rand(3, 5)),
            'metadata' => array_merge([
                'support_contract' => rand(0, 1) === 1 ? 'premium' : 'standard',
                'managed_by' => 'Network Operations Team',
            ], $extraMetadata),
        ];
    }
}
