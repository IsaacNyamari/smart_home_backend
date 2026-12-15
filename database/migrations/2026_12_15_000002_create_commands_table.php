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
        Schema::create('commands', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('device_id')->constrained('devices')->cascadeOnDelete();
            $table->json('command');
            $table->string('state', 16)->default('queued');
            $table->json('result')->nullable();
            // Microsecond precision so that queue order is stable within one second.
            $table->timestamp('created_at', 6)->nullable();
            $table->timestamp('delivered_at', 6)->nullable();
            $table->timestamp('completed_at', 6)->nullable();
            $table->timestamp('expired_at', 6)->nullable();
            $table->timestamp('updated_at', 6)->nullable();

            $table->index(['device_id', 'state', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('commands');
    }
};
