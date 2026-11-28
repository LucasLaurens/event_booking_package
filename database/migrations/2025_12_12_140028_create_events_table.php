<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use LucasLaurens\EventBooking\Domain\Statuses\EventStatus;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create(config('event-booking.table_names.events'), function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('description');
            $table->string('location')->default('');
            $table->timestamp('scheduled_at')->nullable();
            $table->integer('price')->default(0);
            $table->integer('deposit')->default(0);
            $table->integer('threshold')->default(1);
            $table->integer('remaining')->default(1);
            $table->unsignedInteger('cancellation_window_hours');
            $table->unsignedInteger('pending_expiry_hours');
            $table->string('closing_reason')->default('');
            $table->enum('state', EventStatus::listValues())->default(EventStatus::Draft->value);
            // Nullable only for events unlinked from a forgotten owner, kept pseudonymised (ADR 0003).
            $table->unsignedBigInteger('owner_id')->nullable();
            $table->foreign('owner_id')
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
        Schema::dropIfExists(config('event-booking.table_names.events'));
    }

    private function resolveUserTable(): string
    {
        /** @var class-string<Model> $userModel */
        $userModel = config('event-booking.user_model');

        return (new $userModel())->getTable();
    }
};
