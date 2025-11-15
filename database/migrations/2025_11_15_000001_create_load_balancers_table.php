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
        Schema::create('load_balancers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('type', ['f5', 'citrix_adc', 'nginx', 'haproxy', 'aws_elb', 'azure_lb', 'other'])->default('f5');
            $table->string('manufacturer')->nullable();
            $table->string('hostname')->unique();
            $table->string('ip_address')->nullable();
            $table->enum('status', ['active', 'maintenance', 'failed', 'decommissioned'])->default('active');
            $table->string('location')->nullable();
            $table->string('firmware_version')->nullable();
            $table->date('license_expiration')->nullable();
            $table->json('virtual_servers')->nullable(); // Array of virtual server configurations
            $table->json('pools')->nullable(); // Array of backend pool configurations
            $table->json('health_monitors')->nullable(); // Array of health monitoring configurations
            $table->json('config')->nullable(); // General configuration details
            $table->json('metadata')->nullable(); // Additional flexible data
            $table->timestamps();

            // Indexes for faster queries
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
        Schema::dropIfExists('load_balancers');
    }
};
