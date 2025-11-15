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
        Schema::create('network_segments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('type', ['vlan', 'subnet', 'management', 'dmz', 'guest', 'iot'])->default('vlan');
            $table->integer('vlan_id')->nullable();
            $table->string('subnet'); // e.g., 10.0.1.0
            $table->string('subnet_mask'); // e.g., 255.255.255.0
            $table->string('gateway')->nullable();
            $table->json('dns_servers')->nullable(); // Array of DNS server IPs
            $table->boolean('dhcp_enabled')->default(false);
            $table->string('dhcp_range_start')->nullable();
            $table->string('dhcp_range_end')->nullable();
            $table->string('location')->nullable();
            $table->enum('status', ['active', 'inactive', 'planned', 'deprecated'])->default('active');
            $table->json('metadata')->nullable();
            $table->timestamps();

            // Indexes
            $table->index('vlan_id');
            $table->index('type');
            $table->index('status');
            $table->index('location');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('network_segments');
    }
};
