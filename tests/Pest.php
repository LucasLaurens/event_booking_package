<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Tests\TestCase;
use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Domain\States\EventStatus;
use LucasLaurens\EventBooking\Domain\ValueObjects\{Capacity, Money};

pest()->extend(TestCase::class)
    ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature');

/**
 * @return list<ReflectionClass<object>>
 */
function findUseCaseClasses(): array
{
    $sourceRoot = (string) realpath(__DIR__ . '/../src');
    $files = glob($sourceRoot . '/Application/UseCases/{*,*/*}/*.php', GLOB_BRACE) ?: [];

    return array_values(array_map(
        fn (string $file): ReflectionClass => new ReflectionClass(
            'LucasLaurens\\EventBooking\\' . str_replace(['/', '.php'], ['\\', ''], mb_substr($file, mb_strlen($sourceRoot) + 1)),
        ),
        $files,
    ));
}

/**
 * @return array<string, mixed>
 */
function buildEventArguments(): array
{
    return [
        'id' => fake()->numberBetween(1, 1_000),
        'ownerId' => 1,
        'name' => fake()->words(3, true),
        'description' => fake()->sentence(),
        'location' => fake()->address(),
        'scheduledAt' => new DateTimeImmutable('+1 month'),
        'price' => Money::ofCents(25_000),
        'deposit' => Money::ofCents(5_000),
        'capacity' => Capacity::ofSpots(10),
        'remainingSpots' => 10,
        'status' => EventStatus::Published,
        'cancellationWindowHours' => 48,
        'closingReason' => '',
        'pendingExpiryHours' => 24,
    ];
}

function buildEvent(EventStatus $status = EventStatus::Published, int $remaining = 10, string $scheduledAt = '+1 month', int $ownerId = 1, int $cancellationWindowHours = 48, int $deposit = 5_000): Event
{
    return new Event(...[
        ...buildEventArguments(),
        'ownerId' => $ownerId,
        'scheduledAt' => new DateTimeImmutable($scheduledAt),
        'deposit' => Money::ofCents($deposit),
        'remainingSpots' => $remaining,
        'status' => $status,
        'cancellationWindowHours' => $cancellationWindowHours,
    ]);
}

function buildStranger(): UserActor
{
    return UserActor::ofUser(fake()->numberBetween(2, 1_000));
}
