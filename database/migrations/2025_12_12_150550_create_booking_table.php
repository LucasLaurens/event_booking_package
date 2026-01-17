<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use LucasLaurens\EventBooking\Domain\Enums\{BookingStatus};

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table): void {
            $table->id();
            $table->integer('total')->default(0);
            // todo: Is this a real need ?
            $table->integer('remaining')->default(0);
            $table->enum(
                'status',
                collect(BookingStatus::cases())
                    ->map(fn (BookingStatus $case) => $case->value)
                    ->all()
            )->default(BookingStatus::DRAFT->value);
            $table->unsignedBigInteger('event_id');
            $table->foreign('event_id')
                ->references('id')
                ->on('events');
            $table->unsignedBigInteger('user_id');
            $table->foreign('user_id')
                ->references('id')
                ->on('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
