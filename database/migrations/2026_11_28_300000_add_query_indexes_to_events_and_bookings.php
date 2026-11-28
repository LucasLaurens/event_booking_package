<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Foreign keys get no index on PostgreSQL or SQLite, and none covers the state filters on any database.
        Schema::table(config('event-booking.table_names.events'), function (Blueprint $table): void {
            $table->index(['state', 'scheduled_at']);
            $table->index(['owner_id', 'scheduled_at']);
        });

        Schema::table(config('event-booking.table_names.bookings'), function (Blueprint $table): void {
            $table->index(['event_id', 'state']);
            $table->index(['user_id', 'state']);
            $table->index('state');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table(config('event-booking.table_names.bookings'), function (Blueprint $table): void {
            $table->dropIndex(['event_id', 'state']);
            $table->dropIndex(['user_id', 'state']);
            $table->dropIndex(['state']);
        });

        Schema::table(config('event-booking.table_names.events'), function (Blueprint $table): void {
            $table->dropIndex(['state', 'scheduled_at']);
            $table->dropIndex(['owner_id', 'scheduled_at']);
        });
    }
};
