<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sewa armada selalu dengan supir: tarif dengan supir menjadi tarif dasar.
        DB::table('vehicles')
            ->whereNotNull('price_with_driver')
            ->update(['price_per_day' => DB::raw('price_with_driver')]);

        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn(['price_with_driver', 'price_without_driver']);
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->unsignedBigInteger('price_with_driver')->nullable()->after('price_per_day');
            $table->unsignedBigInteger('price_without_driver')->nullable()->after('price_with_driver');
        });
    }
};
