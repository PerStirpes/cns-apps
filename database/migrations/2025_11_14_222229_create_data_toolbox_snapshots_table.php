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
        Schema::create('data_toolbox_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained('data_toolbox_jobs')->onDelete('cascade');
            $table->json('data'); // Stores the query results
            $table->integer('row_count')->default(0);
            $table->timestamp('executed_at');
            $table->integer('execution_time_ms')->default(0); // Execution time in milliseconds
            $table->enum('status', ['success', 'failed'])->default('success');
            $table->text('error_message')->nullable();
            $table->timestamps();

            // Index for faster queries
            $table->index(['job_id', 'executed_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('data_toolbox_snapshots');
    }
};
