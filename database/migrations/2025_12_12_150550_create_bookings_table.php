<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use LucasLaurens\EventBooking\Domain\Statuses\BookingStatus;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create(config('event-booking.table_names.bookings'), function (Blueprint $table): void {
            $table->id();
            $table->integer('total')->default(0);
            $table->integer('remaining')->default(0);
            $table->string('cancellation_reason')->default('');
            $table->integer('refund_due')->default(0);
            $table->enum('state', BookingStatus::listValues())->default(BookingStatus::Pending->value);
            $table->unsignedBigInteger('event_id');
            $table->foreign('event_id')
                ->references('id')
                ->on(config('event-booking.table_names.events'));
            // Nullable only for bookings unlinked from a forgotten user, kept pseudonymised (ADR 0003).
            $table->unsignedBigInteger('user_id')->nullable();
            $table->foreign('user_id')
                ->references('id')
                ->on($this->resolveUserTable())->restrictOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists(config('event-booking.table_names.bookings'));
    }

    private function resolveUserTable(): string
    {
        /** @var class-string<Model> $userModel */
        $userModel = config('event-booking.user_model');

        return (new $userModel())->getTable();
    }
};
