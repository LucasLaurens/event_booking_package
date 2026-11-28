<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use LucasLaurens\EventBooking\Domain\Statuses\PaymentStatus;
use LucasLaurens\EventBooking\Domain\ValueObjects\PaymentFailureReason;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{BookingRecord, PaymentRecord};

/**
 * @extends Factory<PaymentRecord>
 */
final class PaymentFactory extends Factory
{
    /** @var class-string<PaymentRecord> */
    protected $model = PaymentRecord::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'id' => fake()->uuid(),
            'booking_id' => BookingRecord::factory(),
            'amount' => fake()->numberBetween(1_000, 1_500),
            'currency' => fake()->currencyCode(),
            'state' => PaymentStatus::Pending,
            'provider' => fake()->word(),
            'provider_reference' => null,
            'failure_reason' => '',
            'raw_message' => '',
            'settled_at' => null,
        ];
    }

    /**
     * The provider reported the money arrived.
     */
    public function succeeded(): self
    {
        return $this->state(fn (): array => [
            'state' => PaymentStatus::Succeeded,
            'provider_reference' => fake()->uuid(),
            'settled_at' => now(),
        ]);
    }

    /**
     * The provider reported the payment will bring no money, with its own message.
     */
    public function failed(): self
    {
        return $this->state(fn (): array => [
            'state' => PaymentStatus::Failed,
            'failure_reason' => fake()->randomElement(PaymentFailureReason::cases())->value,
            'raw_message' => fake()->sentence(),
            'settled_at' => now(),
        ]);
    }
}
