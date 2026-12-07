<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listing_rates', function (Blueprint $table) {
            $table->string('key', 40)->primary();
            $table->decimal('regular_rate', 10, 2)->nullable();
            $table->boolean('published')->default(true);
            $table->decimal('promo_rate', 10, 2)->nullable();
            $table->date('promo_starts_on')->nullable();
            $table->date('promo_ends_on')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listing_rates');
    }
};
