<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use LucasLaurens\EventBooking\Domain\Statuses\RefundStatus;
use LucasLaurens\EventBooking\Domain\ValueObjects\{RefundCause, RefundFailureReason};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{PaymentRecord, RefundRecord};

/**
 * @extends Factory<RefundRecord>
 */
final class RefundFactory extends Factory
{
    /** @var class-string<RefundRecord> */
    protected $model = RefundRecord::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'id' => fake()->uuid(),
            'payment_id' => PaymentRecord::factory(),
            'amount' => fake()->numberBetween(500, 1_000),
            'currency' => fake()->currencyCode(),
            'state' => RefundStatus::Pending,
            'provider' => fake()->word(),
            'provider_reference' => null,
            'failure_reason' => '',
            'raw_message' => '',
            'settled_at' => null,
            'cause' => RefundCause::BookingCancelled,
            'requested_at' => null,
        ];
    }

    /**
     * The provider reported the money went back.
     */
    public function succeeded(): self
    {
        return $this->state(fn (): array => [
            'state' => RefundStatus::Succeeded,
            'provider_reference' => fake()->uuid(),
            'requested_at' => now(),
            'settled_at' => now(),
        ]);
    }

    /**
     * The provider reported the refund gave nothing back, with its own message.
     */
    public function failed(): self
    {
        return $this->state(fn (): array => [
            'state' => RefundStatus::Failed,
            'failure_reason' => fake()->randomElement(RefundFailureReason::cases())->value,
            'raw_message' => fake()->sentence(),
            'requested_at' => now(),
            'settled_at' => now(),
        ]);
    }
}
