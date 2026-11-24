<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Application\Ports\Clock;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Tests\Fixtures\FixedClock;
use LucasLaurens\EventBooking\Domain\Statuses\EventStatus;
use LucasLaurens\EventBooking\Domain\Exceptions\PastEventNotPublishable;
use LucasLaurens\EventBooking\Application\UseCases\Event\PublishEventAction;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\EventRecord;

describe('Clock', function (): void {
    it('reads the time through the clock port', function (): void {
        // Arrange
        $event = EventRecord::factory()->create(['state' => EventStatus::Draft, 'scheduled_at' => now()->addWeek()]);
        app()->instance(Clock::class, new FixedClock(new DateTimeImmutable('+1 month')));

        // Act & Assert
        expect(fn () => app(PublishEventAction::class)->handle(UserActor::ofUser($event->owner_id), $event->id))
            ->toThrow(PastEventNotPublishable::class);
    });
});
