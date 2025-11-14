<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('network_devices', function (Blueprint $table) {
            $table->id();
            $table->enum('device_type', ['switch', 'router', 'firewall', 'blade', 'wireless_controller', 'access_point', 'ise_node'])->default('switch');
            $table->enum('manufacturer', ['cisco', 'juniper', 'palo_alto', 'arista', 'hp', 'dell'])->default('cisco');
            $table->string('model');
            $table->string('hostname')->unique();
            $table->string('ip_address')->nullable();
            $table->string('serial_number')->unique();
            $table->string('firmware_version')->nullable();
            $table->string('location')->nullable();
            $table->enum('status', ['active', 'maintenance', 'decommissioned', 'failed'])->default('active');
            $table->date('purchase_date')->nullable();
            $table->date('warranty_expiration')->nullable();
            $table->json('metadata')->nullable(); // Additional flexible data
            $table->timestamps();

            // Indexes for faster queries
            $table->index(['manufacturer', 'device_type']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('network_devices');
    }
};
