<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use LucasLaurens\EventBooking\Application\UseCases\Gdpr\{ExportUserDataAction, UserDataExport};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Models\{Booking, Event};

describe('Export user data', function (): void {
    it('returns the bookings and the events of the user, nothing of anyone else', function (): void {
        // Arrange
        $user = User::factory()->create();
        $ownedEvents = Event::factory()->count(2)->for($user, 'owner')->create();
        $bookings = Booking::factory()->count(3)->for($user, 'user')->create();
        Event::factory()->create();
        Booking::factory()->create();

        // Act
        $export = app(ExportUserDataAction::class)->handle(new SystemActor(), $user->id);

        // Assert
        expect($export)->toBeInstanceOf(UserDataExport::class)
            ->and(array_map(fn ($event): int => $event->id, $export->ownedEvents))->toEqualCanonicalizing($ownedEvents->pluck('id')->all())
            ->and(array_map(fn ($booking): int => $booking->id, $export->bookings))->toEqualCanonicalizing($bookings->pluck('id')->all());
    });
});
