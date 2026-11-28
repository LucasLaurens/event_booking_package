<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Application\Ports\{BookingGateway, EventGateway};
use LucasLaurens\EventBooking\Domain\Exceptions\{BookingNotFound, EventNotFound};
use LucasLaurens\EventBooking\Application\UseCases\Booking\BookEventAction;
use LucasLaurens\EventBooking\Application\UseCases\Event\PublishEventAction;

describe('Missing records', function (): void {
    it('refuses an unknown booking with a package exception', function (string $method): void {
        // Arrange
        $missingId = fake()->numberBetween(1, 1_000);

        // Act & Assert
        expect(fn () => app(BookingGateway::class)->{$method}($missingId))
            ->toThrow(BookingNotFound::class, sprintf('No booking #%d.', $missingId));
    })->with(['find', 'findForUpdate']);

    it('refuses an unknown event with a package exception', function (string $method): void {
        // Arrange
        $missingId = fake()->numberBetween(1, 1_000);

        // Act & Assert
        expect(fn () => app(EventGateway::class)->{$method}($missingId))
            ->toThrow(EventNotFound::class, sprintf('No event #%d.', $missingId));
    })->with(['find', 'findForUpdate']);

    it('lets an action refuse an unknown event with a package exception', function (string $action): void {
        // Arrange
        $actor = UserActor::ofUser(User::factory()->create()->id);

        // Act & Assert
        expect(fn () => app($action)->handle($actor, fake()->numberBetween(1, 1_000)))
            ->toThrow(EventNotFound::class);
    })->with([PublishEventAction::class, BookEventAction::class]);
});
