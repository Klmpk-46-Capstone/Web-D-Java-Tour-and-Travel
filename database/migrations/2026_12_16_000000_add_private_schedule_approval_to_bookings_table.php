<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('private_schedule_status', 30)
                ->default('pending_discussion')
                ->after('private_return_date');
            $table->text('private_schedule_notes')
                ->nullable()
                ->after('private_schedule_status');
            $table->timestamp('private_schedule_reviewed_at')
                ->nullable()
                ->after('private_schedule_notes');
            $table->foreignId('private_schedule_reviewed_by')
                ->nullable()
                ->after('private_schedule_reviewed_at')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('private_schedule_reviewed_by');
            $table->dropColumn([
                'private_schedule_status',
                'private_schedule_notes',
                'private_schedule_reviewed_at',
            ]);
        });
    }
};
