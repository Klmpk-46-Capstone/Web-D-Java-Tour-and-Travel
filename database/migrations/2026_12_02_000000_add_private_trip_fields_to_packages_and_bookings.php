<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->json('private_pricing')->nullable()->after('price');
            $table->unsignedBigInteger('tour_guide_fee')->default(350000)->after('private_pricing');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->string('trip_type', 20)->default('sharing')->index()->after('package_id');
            $table->date('private_departure_date')->nullable()->after('trip_type');
            $table->date('private_return_date')->nullable()->after('private_departure_date');
            $table->boolean('include_tour_guide')->default(false)->after('private_return_date');
            $table->unsignedBigInteger('tour_guide_fee')->default(0)->after('include_tour_guide');
            $table->unsignedBigInteger('unit_price')->nullable()->after('tour_guide_fee');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn([
                'trip_type',
                'private_departure_date',
                'private_return_date',
                'include_tour_guide',
                'tour_guide_fee',
                'unit_price',
            ]);
        });

        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn([
                'private_pricing',
                'tour_guide_fee',
            ]);
        });
    }
};
