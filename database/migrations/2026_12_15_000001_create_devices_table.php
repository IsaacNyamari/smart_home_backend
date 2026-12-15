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
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('device_id', 32);
            $table->string('name', 100);
            // SHA-256 (hex) of the 64-character device token. The token itself is never stored.
            $table->char('token_hash', 64)->unique();
            $table->string('firmware', 32)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->json('pins')->nullable();
            $table->timestamp('status_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'device_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
