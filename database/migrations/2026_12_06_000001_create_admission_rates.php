<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admission_rates', function (Blueprint $table) {
            $table->string('code')->primary();
            $table->string('label');
            $table->decimal('adult', 10, 2);
            $table->decimal('child', 10, 2);
        });

        DB::table('admission_rates')->insert([
            ['code' => 'entrance', 'label' => 'Resort entrance', 'adult' => 50, 'child' => 30],
            ['code' => 'pool_day', 'label' => 'Day swimming', 'adult' => 100, 'child' => 80],
            ['code' => 'pool_night', 'label' => 'Night swimming (6–9 PM)', 'adult' => 150, 'child' => 100],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_rates');
    }
};
