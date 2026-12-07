<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookable_spaces', function (Blueprint $table) {
            $table->unsignedInteger('capacity')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('bookable_spaces')->whereNull('capacity')->exists()) {
            throw new RuntimeException('Set a capacity for each unlimited cottage before rolling back.');
        }

        Schema::table('bookable_spaces', function (Blueprint $table) {
            $table->unsignedInteger('capacity')->nullable(false)->change();
        });
    }
};
