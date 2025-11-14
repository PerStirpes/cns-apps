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
        Schema::create('data_toolbox_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('type', ['postgres', 'mongodb'])->default('postgres');
            $table->text('query')->nullable(); // SQL query for postgres
            $table->string('collection')->nullable(); // Collection name for mongodb
            $table->json('mongodb_filter')->nullable(); // MongoDB filter criteria
            $table->string('cron_expression')->default('*/5 * * * *'); // Every 5 minutes default
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_run_at')->nullable();
            $table->enum('last_status', ['pending', 'running', 'success', 'failed'])->default('pending');
            $table->text('last_error')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('data_toolbox_jobs');
    }
};
