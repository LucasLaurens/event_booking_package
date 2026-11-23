<?php

declare(strict_types=1);

arch('package code is free of debugging and deprecated PHP functions')
    ->preset()->php();

arch('package code avoids insecure PHP functions')
    ->preset()->security();

// Allow-list, each entry with its reason:
// - Infrastructure Eloquent models: they need protected methods and stay extendable by hosts
//   (config `event-booking.models`).
// - Domain\Exceptions\EventBookingException: abstract on purpose, hosts catch it to handle every package rule.
// - Tests: the base test case is abstract by nature.
arch('package classes are final, strictly typed and strictly compared')
    ->preset()->strict()
    ->ignoring([
        'LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Models\Event',
        'LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Models\Booking',
        'LucasLaurens\EventBooking\Domain\Exceptions\EventBookingException',
        'LucasLaurens\EventBooking\Tests',
    ]);

arch('storage contracts are Gateway interfaces owned by the Application layer')
    ->expect('LucasLaurens\EventBooking\Application\Gateways')
    ->toBeInterfaces()
    ->toHaveSuffix('Gateway');

arch('the Infrastructure layer only implements contracts, it declares none')
    ->expect('LucasLaurens\EventBooking\Infrastructure')
    ->not->toBeInterfaces();

arch('the Application layer depends on no Infrastructure nor database facade')
    ->expect('LucasLaurens\EventBooking\Application')
    ->not->toUse([
        'LucasLaurens\EventBooking\Infrastructure',
        'Illuminate\Support\Facades\DB',
    ]);

arch('states are enums owning their transition table')
    ->expect('LucasLaurens\EventBooking\Domain\States')
    ->toBeEnums();

arch('the package does not depend on spatie/laravel-model-states')
    ->expect('LucasLaurens\EventBooking')
    ->not->toUse('Spatie\ModelStates');

arch('domain events are immutable')
    ->expect('LucasLaurens\EventBooking\Domain\Events')
    ->classes()
    ->toBeReadonly()
    ->toImplement('LucasLaurens\EventBooking\Domain\Events\DomainEvent');

arch('domain events are free of Laravel')
    ->expect('LucasLaurens\EventBooking\Domain\Events')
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

/**
 * @return list<ReflectionClass<object>>
 */
function findUseCaseClasses(): array
{
    $sourceRoot = (string) realpath(__DIR__ . '/../../src');
    $files = glob($sourceRoot . '/Application/UseCases/{*,*/*}/*.php', GLOB_BRACE) ?: [];

    return array_values(array_map(
        fn (string $file): ReflectionClass => new ReflectionClass(
            'LucasLaurens\\EventBooking\\' . str_replace(['/', '.php'], ['\\', ''], substr($file, strlen($sourceRoot) + 1)),
        ),
        $files,
    ));
}

test('use case classes are immutable: actions, request and response models', function (): void {
    // Arrange
    $classes = array_filter(findUseCaseClasses(), fn (ReflectionClass $class): bool => ! $class->isInterface());

    // Act
    $mutableClasses = array_filter(
        $classes,
        fn (ReflectionClass $class): bool => ! ($class->isFinal() && $class->isReadOnly()),
    );

    // Assert
    expect($classes)->not->toBeEmpty()
        ->and(array_map(fn (ReflectionClass $class): string => $class->getName(), $mutableClasses))->toBeEmpty();
});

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
