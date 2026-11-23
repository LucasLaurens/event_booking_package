<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use LucasLaurens\EventBooking\Domain\Exceptions\EventBookingException;
use LucasLaurens\EventBooking\Domain\ValueObjects\{Capacity, EventRevision, Money};
use LucasLaurens\EventBooking\Infrastructure\Validation\EventValidationRules;

/**
 * @param array<string, mixed> $data
 */
function isAcceptedByTheDomain(array $data): bool
{
    try {
        $revision = new EventRevision(
            name: $data['name'],
            description: $data['description'],
            location: $data['location'],
            scheduledAt: CarbonImmutable::parse($data['scheduled_at']),
            price: Money::ofCents($data['price']),
            deposit: Money::ofCents($data['deposit']),
            capacity: Capacity::ofSpots($data['threshold']),
            cancellationWindowHours: $data['cancellation_window_hours'],
            pendingExpiryHours: $data['pending_expiry_hours'],
        );
        $revision->ensureScheduledAfter(CarbonImmutable::now());

        return true;
    } catch (EventBookingException) {
        return false;
    }
}

/**
 * @param array<string, mixed> $overrides
 *
 * @return array<string, mixed>
 */
function buildEventData(array $overrides): array
{
    return [
        'name' => 'Summer concert',
        'description' => 'Open air',
        'location' => 'Lyon',
        'scheduled_at' => now()->addMonth()->toDateTimeString(),
        'price' => 25_000,
        'deposit' => 5_000,
        'threshold' => 10,
        'cancellation_window_hours' => 48,
        'pending_expiry_hours' => 24,
        ...$overrides,
    ];
}

describe('Public validation rules', function (): void {
    it('accept exactly what the domain accepts', function (array $overrides, bool $expectedValid): void {
        // Arrange
        $data = buildEventData($overrides);

        // Act
        $passesForms = Validator::make($data, EventValidationRules::buildStoreRules())->passes();
        $passesDomain = isAcceptedByTheDomain($data);

        // Assert
        expect($passesForms)->toBe($expectedValid)
            ->and($passesDomain)->toBe($expectedValid);
    })->with([
        'valid event' => [[], true],
        'name of 2 characters' => [['name' => 'ab'], false],
        'name of 3 characters' => [['name' => 'abc'], true],
        'name of 256 characters' => [['name' => str_repeat('a', 256)], false],
        'description of 256 characters' => [['description' => str_repeat('a', 256)], false],
        'location of 256 characters' => [['location' => str_repeat('a', 256)], false],
        'deposit above the price' => [['price' => 5_000, 'deposit' => 5_001], false],
        'deposit equal to the price' => [['price' => 5_000, 'deposit' => 5_000], true],
        'free event' => [['price' => 0, 'deposit' => 0], true],
        'negative price' => [['price' => -1], false],
        'no spot' => [['threshold' => 0], false],
        'one spot' => [['threshold' => 1], true],
        'date in the past' => [['scheduled_at' => now()->subDay()->toDateTimeString()], false],
        'negative cancellation window' => [['cancellation_window_hours' => -1], false],
        'no cancellation window' => [['cancellation_window_hours' => 0], true],
        'pending expiry of 1 hour' => [['pending_expiry_hours' => 1], true],
        'no pending expiry' => [['pending_expiry_hours' => 0], false],
    ]);

    it('require the cancellation window and the pending expiry on update only', function (): void {
        // Arrange
        $data = buildEventData([]);
        unset($data['cancellation_window_hours'], $data['pending_expiry_hours']);

        // Act & Assert
        expect(Validator::make($data, EventValidationRules::buildStoreRules())->passes())->toBeTrue()
            ->and(Validator::make($data, EventValidationRules::buildUpdateRules())->passes())->toBeFalse();
    });
});
