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
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('type', ['network_device', 'job', 'custom', 'system'])->default('custom');
            $table->string('category')->nullable(); // e.g., 'inventory', 'performance', 'compliance'
            $table->text('query')->nullable(); // SQL or MongoDB query
            $table->json('parameters')->nullable(); // Query parameters
            $table->json('columns')->nullable(); // Column definitions for display
            $table->json('filters')->nullable(); // Applied filters
            $table->string('sort_by')->nullable();
            $table->enum('sort_direction', ['asc', 'desc'])->default('asc');
            $table->boolean('is_public')->default(false);
            $table->string('created_by')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            // Indexes
            $table->index('type');
            $table->index('category');
            $table->index('created_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
