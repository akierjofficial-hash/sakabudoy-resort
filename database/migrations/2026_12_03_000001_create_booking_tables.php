<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookable_spaces', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('type', 24);
            $table->unsignedInteger('capacity');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('booking_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guest_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('bookable_space_id')->constrained()->restrictOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedInteger('party_size');
            $table->string('status', 16)->default('pending');
            $table->uuid('idempotency_key');
            $table->timestamps();

            $table->unique(['guest_id', 'idempotency_key']);
            $table->index(['status', 'id']);
            $table->index(['bookable_space_id', 'status', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_requests');
        Schema::dropIfExists('bookable_spaces');
    }
};
