<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listing_rates', function (Blueprint $table) {
            $table->unsignedInteger('capacity_from')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('listing_rates', function (Blueprint $table) {
            $table->dropColumn('capacity_from');
        });
    }
};
