<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookable_spaces', function (Blueprint $table) {
            $table->string('listing_key', 40)->nullable();
            $table->foreign('listing_key')->references('key')->on('listing_rates')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('bookable_spaces', function (Blueprint $table) {
            $table->dropForeign(['listing_key']);
            $table->dropColumn('listing_key');
        });
    }
};
