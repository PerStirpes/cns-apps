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
        Schema::create('mongo_connections', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('host');
            $table->integer('port')->default(27017);
            $table->string('database');
            $table->string('username')->nullable();
            $table->text('password')->nullable(); // Encrypted
            $table->string('auth_database')->nullable();
            $table->json('options')->nullable(); // Connection options (SSL, replica set, etc.)
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_connected_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            // Indexes
            $table->index('is_active');
            $table->index('host');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mongo_connections');
    }
};
