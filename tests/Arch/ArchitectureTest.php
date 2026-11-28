<?php

declare(strict_types=1);

arch('package code is free of debugging and deprecated PHP functions')
    ->preset()->php();

arch('package code avoids insecure PHP functions')
    ->preset()->security();

// Classes a host may extend. Neither final nor readonly: a readonly parent would force every
// host subclass to be readonly too. Opening another class later is not a breaking change.
const EXTENSION_POINTS = [
    'LucasLaurens\EventBooking\Infrastructure\Authorization\EventPolicy',
    'LucasLaurens\EventBooking\Infrastructure\Authorization\BookingPolicy',
    'LucasLaurens\EventBooking\Http\Resources\EventResource',
    'LucasLaurens\EventBooking\Http\Resources\EventCollection',
];

// Allow-list, each entry with its reason:
// - Infrastructure Eloquent models: they need protected methods. The event and booking records
//   also stay extendable by hosts (config `event-booking.models`); the payment and refund records are final.
// - EXTENSION_POINTS: open to host subclasses.
// - Domain\Exceptions\EventBookingException: abstract on purpose, hosts catch it to handle every package rule.
// - Tests: the base test case is abstract by nature.
arch('package classes are final, strictly typed and strictly compared')
    ->preset()->strict()
    ->ignoring([
        'LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\EventRecord',
        'LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\BookingRecord',
        'LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\PaymentRecord',
        'LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\RefundRecord',
        'LucasLaurens\EventBooking\Domain\Exceptions\EventBookingException',
        'LucasLaurens\EventBooking\Tests',
        ...EXTENSION_POINTS,
    ]);

arch('extension points stay open to host subclasses')
    ->expect(EXTENSION_POINTS)
    ->not->toBeFinal()
    ->not->toBeReadonly();

arch('ports are interfaces owned by the Application layer')
    ->expect('LucasLaurens\EventBooking\Application\Ports')
    ->toBeInterfaces();

arch('the Infrastructure layer only implements contracts, it declares none')
    ->expect('LucasLaurens\EventBooking\Infrastructure')
    ->not->toBeInterfaces();

arch('the Application layer depends on no Infrastructure nor framework')
    ->expect('LucasLaurens\EventBooking\Application')
    ->not->toUse([
        'LucasLaurens\EventBooking\Infrastructure',
        'LucasLaurens\EventBooking\Http',
        'LucasLaurens\EventBooking\Console',
        'Illuminate',
        'Carbon',
    ])
    // EventResponse::$scheduledAt is a public CarbonImmutable since 1.0; it becomes a DateTimeImmutable in 2.0 (ADR 0002).
    ->ignoring('LucasLaurens\EventBooking\Application\UseCases\Event\EventResponse');

arch('the one Application class allowed to use Carbon depends on nothing else from the framework')
    ->expect('LucasLaurens\EventBooking\Application\UseCases\Event\EventResponse')
    ->not->toUse([
        'LucasLaurens\EventBooking\Infrastructure',
        'LucasLaurens\EventBooking\Http',
        'LucasLaurens\EventBooking\Console',
        'Illuminate',
    ]);

arch('states are enums owning their transition table')
    ->expect('LucasLaurens\EventBooking\Domain\Statuses')
    ->toBeEnums()
    ->ignoring('LucasLaurens\EventBooking\Domain\Statuses\HasTransitionTable');

arch('the package does not depend on spatie/laravel-model-states')
    ->expect('LucasLaurens\EventBooking')
    ->not->toUse('Spatie\ModelStates');

arch('domain events share one contract')
    ->expect('LucasLaurens\EventBooking\Domain\DomainEvents')
    ->classes()
    ->toImplement('LucasLaurens\EventBooking\Domain\DomainEvents\DomainEvent');

// Entities change state over their life, Eloquent records are framework models and extension points
// stay open, so none of them is listed.
arch('value objects, actors, domain events, use cases and adapters are immutable')
    ->expect([
        'LucasLaurens\EventBooking\Domain\DomainEvents',
        'LucasLaurens\EventBooking\Domain\ValueObjects',
        'LucasLaurens\EventBooking\Domain\Actors',
        'LucasLaurens\EventBooking\Application',
        'LucasLaurens\EventBooking\Infrastructure',
    ])
    ->classes()
    ->toBeReadonly()
    ->ignoring([
        'LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records',
        ...EXTENSION_POINTS,
    ]);

arch('domain events are free of Laravel')
    ->expect('LucasLaurens\EventBooking\Domain\DomainEvents')
    ->not->toUse('Illuminate');

arch('the Domain depends on nothing outside itself')
    ->expect('LucasLaurens\EventBooking\Domain')
    ->not->toUse([
        'Illuminate',
        'Carbon',
        'LucasLaurens\EventBooking\Application',
        'LucasLaurens\EventBooking\Infrastructure',
        'LucasLaurens\EventBooking\Http',
    ]);

arch('the package does not depend on spatie/laravel-data')
    ->expect('LucasLaurens\EventBooking')
    ->not->toUse('Spatie\LaravelData');

arch('every package exception extends the package base exception')
    ->expect('LucasLaurens\EventBooking\Domain\Exceptions')
    ->classes()
    ->toExtend('LucasLaurens\EventBooking\Domain\Exceptions\EventBookingException')
    ->ignoring('LucasLaurens\EventBooking\Domain\Exceptions\EventBookingException');

test('every action is reachable through an interface', function (): void {
    // Arrange
    $actions = array_filter(
        findUseCaseClasses(),
        fn (ReflectionClass $class): bool => str_ends_with($class->getShortName(), 'Action'),
    );

    // Act
    $actionsWithoutInterface = array_filter(
        $actions,
        fn (ReflectionClass $class): bool => [] === $class->getInterfaceNames(),
    );

    // Assert
    expect($actions)->not->toBeEmpty()
        ->and(array_map(fn (ReflectionClass $class): string => $class->getName(), $actionsWithoutInterface))->toBeEmpty();
});

test('every action is told who performs it', function (): void {
    // Arrange
    $actions = array_filter(
        findUseCaseClasses(),
        fn (ReflectionClass $class): bool => str_ends_with($class->getShortName(), 'Action'),
    );

    // Act
    $actionsWithoutActor = array_filter($actions, function (ReflectionClass $class): bool {
        $firstParameterType = $class->getMethod('handle')->getParameters()[0]->getType();

        return ! $firstParameterType instanceof ReflectionNamedType
            || ! is_a($firstParameterType->getName(), 'LucasLaurens\EventBooking\Domain\Actors\Actor', true);
    });

    // Assert
    expect($actions)->not->toBeEmpty()
        ->and(array_map(fn (ReflectionClass $class): string => $class->getName(), $actionsWithoutActor))->toBeEmpty();
});
