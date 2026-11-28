<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Tests\TestCase;
use LucasLaurens\EventBooking\Domain\Entities\{Booking, Event};
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Domain\Statuses\{BookingStatus, EventStatus};
use LucasLaurens\EventBooking\Domain\ValueObjects\{Capacity, EventDetails, Money, ProviderText};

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
 * @param array<string, mixed> $overrides
 */
function buildDetails(array $overrides = []): EventDetails
{
    return new EventDetails(...[
        'name' => fake()->words(3, true),
        'description' => fake()->sentence(),
        'location' => fake()->city(),
        'scheduledAt' => new DateTimeImmutable('+1 month'),
        'price' => Money::ofCents(25_000),
        'deposit' => Money::ofCents(5_000),
        'capacity' => Capacity::ofSpots(10),
        'cancellationWindowHours' => 48,
        'pendingExpiryHours' => 24,
        ...$overrides,
    ]);
}

function buildEvent(
    EventStatus $status = EventStatus::Published,
    int $remaining = 10,
    string|DateTimeImmutable $scheduledAt = '+1 month',
    ?int $ownerId = 1,
    int $cancellationWindowHours = 48,
    int $deposit = 5_000,
): Event {
    return new Event(
        id: fake()->numberBetween(1, 1_000),
        ownerId: $ownerId,
        details: buildDetails([
            'scheduledAt' => $scheduledAt instanceof DateTimeImmutable ? $scheduledAt : new DateTimeImmutable($scheduledAt),
            'deposit' => Money::ofCents($deposit),
            'cancellationWindowHours' => $cancellationWindowHours,
        ]),
        remainingSpots: $remaining,
        status: $status,
        closingReason: '',
    );
}

// Owners and strangers draw from ranges apart from each other and from the fixed ids below, so they never collide.
function fakeOwnerId(): int
{
    return fake()->numberBetween(1_001, 2_000);
}

function buildStranger(): UserActor
{
    return UserActor::ofUser(fake()->numberBetween(2_001, 3_000));
}

const PARTICIPANT_ID = 7;
const OWNER_ID = 1;

function buildBooking(BookingStatus $status, int $paid = 5_000, string $createdAt = 'now'): Booking
{
    return new Booking(
        id: fake()->numberBetween(1, 1_000),
        eventId: fake()->numberBetween(1, 1_000),
        userId: PARTICIPANT_ID,
        amountPaid: Money::ofCents($paid),
        balance: Money::ofCents(25_000 - $paid),
        status: $status,
        cancellationReason: '',
        refundDue: Money::zero(),
        createdAt: new DateTimeImmutable($createdAt),
    );
}

/**
 * Two bytes per 'é': cutting in the middle of one would leave invalid UTF-8.
 */
function buildOversizeReference(): string
{
    return str_repeat(fake()->randomLetter() . 'é', ProviderText::REFERENCE_MAX_BYTES);
}

function buildOversizeRawMessage(): string
{
    return str_repeat(fake()->randomLetter() . 'é', ProviderText::RAW_MESSAGE_MAX_BYTES);
}
