<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use LucasLaurens\EventBooking\Domain\Enums\EventStatus;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('description');
            $table->timestamp('scheduled_at')->nullable();
            $table->integer('price')->default(0);
            $table->tinyInteger('has_deposit')->default(0);
            $table->integer('deposit')->default(0);
            // todo: add has_threshold
            $table->integer('threshold')->default(1);
            $table->integer('remaining')->default(1);
            $table->enum(
                'status',
                collect(EventStatus::cases())
                    ->map(fn (EventStatus $case) => $case->value)
                    ->all()
            )->default(EventStatus::DRAFT->value);
            $table->unsignedBigInteger('owner_id');
            $table->foreign('owner_id')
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
        Schema::dropIfExists('events');
    }
};
