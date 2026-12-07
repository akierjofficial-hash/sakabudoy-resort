<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking_requests', function (Blueprint $table) {
            $table->dropForeign(['guest_id']);
        });
        Schema::table('booking_requests', function (Blueprint $table) {
            $table->foreignId('guest_id')->nullable()->change();
            $table->string('source', 16)->default('website');
            $table->string('offline_guest_name')->nullable();
            $table->string('offline_guest_contact')->nullable();
            $table->foreign('guest_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::create('booking_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_request_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('action', 24);
            $table->dateTime('occurred_at');
            $table->dateTime('previous_starts_at')->nullable();
            $table->dateTime('previous_ends_at')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
        });
    }

    public function down(): void
    {
        if (DB::table('booking_events')->exists() || DB::table('booking_requests')->whereNull('guest_id')->exists()) {
            throw new RuntimeException('Staff booking history exists. This migration cannot be rolled back without losing it.');
        }

        Schema::dropIfExists('booking_events');
        Schema::table('booking_requests', function (Blueprint $table) {
            $table->dropForeign(['guest_id']);
        });
        Schema::table('booking_requests', function (Blueprint $table) {
            $table->foreignId('guest_id')->nullable(false)->change();
            $table->dropColumn(['source', 'offline_guest_name', 'offline_guest_contact']);
            $table->foreign('guest_id')->references('id')->on('users')->restrictOnDelete();
        });
    }
};
