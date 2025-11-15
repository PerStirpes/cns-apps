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
        Schema::create('wan_circuits', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('circuit_id')->unique();
            $table->enum('type', ['mpls', 'internet', 'p2p', 'vpn', 'dark_fiber', 'ethernet'])->default('internet');
            $table->string('provider');
            $table->integer('bandwidth_mbps'); // Bandwidth in Mbps
            $table->string('location_a'); // Site A
            $table->string('location_z'); // Site Z
            $table->decimal('monthly_cost', 10, 2)->nullable();
            $table->string('currency', 3)->default('USD');
            $table->date('contract_start_date')->nullable();
            $table->date('contract_end_date')->nullable();
            $table->enum('status', ['active', 'inactive', 'pending', 'decommissioned'])->default('active');
            $table->string('ipv4_network')->nullable(); // e.g., 192.168.1.0/30
            $table->string('ipv6_network')->nullable();
            $table->integer('vlan_id')->nullable();
            $table->decimal('sla_percentage', 5, 2)->nullable(); // e.g., 99.99
            $table->json('contact_info')->nullable(); // Provider contacts
            $table->json('metadata')->nullable();
            $table->timestamps();

            // Indexes
            $table->index('type');
            $table->index('provider');
            $table->index('status');
            $table->index('contract_end_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wan_circuits');
    }
};
