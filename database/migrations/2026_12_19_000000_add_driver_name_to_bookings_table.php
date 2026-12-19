<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('bookings', 'driver_name')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->string('driver_name', 120)->nullable()->after('vehicle_unit_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('bookings', 'driver_name')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->dropColumn('driver_name');
            });
        }
    }
};

