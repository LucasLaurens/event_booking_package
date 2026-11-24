<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\ValueObjects\Money;
use LucasLaurens\EventBooking\Domain\Actors\{SystemActor, UserActor};
use LucasLaurens\EventBooking\Domain\Statuses\{BookingStatus, EventStatus};
use LucasLaurens\EventBooking\Domain\DomainEvents\{BookingActivated, BookingCancelled, BookingDone, EventClosed, EventDone, EventPublished, EventRescheduled};

describe('Recorded domain events', function (): void {
    it('records what happened to an event, once', function (): void {
        // Arrange
        $event = buildEvent(EventStatus::Draft, ownerId: 1);

        // Act
        $event->publish(UserActor::ofUser(1), new DateTimeImmutable());
        $first = $event->releaseEvents();
        $second = $event->releaseEvents();

        // Assert
        expect($first)->toEqual([new EventPublished($event->id)])
            ->and($second)->toBe([]);
    });

    it('records closing and finishing', function (): void {
        // Arrange
        $closed = buildEvent(EventStatus::Published, ownerId: 1);
        $finished = buildEvent(EventStatus::Published, scheduledAt: '-2 days');

        // Act
        $closed->close(UserActor::ofUser(1), '');
        $finished->finish(new SystemActor(), new DateTimeImmutable());

        // Assert
        expect($closed->releaseEvents())->toEqual([new EventClosed($closed->id)])
            ->and($finished->releaseEvents())->toEqual([new EventDone($finished->id)]);
    });

    it('records a new date of a published event, not of a draft', function (): void {
        // Arrange
        $published = buildEvent(EventStatus::Published, ownerId: 1);
        $draft = buildEvent(EventStatus::Draft, ownerId: 1);
        $moved = buildDetails(['scheduledAt' => new DateTimeImmutable('+2 months')]);

        // Act
        $revisedPublished = $published->revise(UserActor::ofUser(1), $moved, new DateTimeImmutable());
        $revisedDraft = $draft->revise(UserActor::ofUser(1), $moved, new DateTimeImmutable());

        // Assert
        expect($revisedPublished->releaseEvents())->toEqual([new EventRescheduled($published->id)])
            ->and($revisedDraft->releaseEvents())->toBe([]);
    });

    it('records what happened to a booking', function (): void {
        // Arrange
        $event = buildEvent(EventStatus::Published, ownerId: OWNER_ID, scheduledAt: '+5 days');
        $paid = buildBooking(BookingStatus::Pending, paid: 0);
        $cancelled = buildBooking(BookingStatus::Active, paid: 5_000);
        $done = buildBooking(BookingStatus::Active);
        $reason = fake()->sentence();

        // Act
        $paid->recordDepositPayment(Money::ofCents(5_000), $event);
        $cancelled->cancel(UserActor::ofUser(PARTICIPANT_ID), $event, new DateTimeImmutable(), $reason);
        $done->finish(new SystemActor(), buildEvent(scheduledAt: '-1 day'), new DateTimeImmutable());

        // Assert
        expect($paid->releaseEvents())->toEqual([new BookingActivated($paid->id, $paid->eventId)])
            ->and($cancelled->releaseEvents())->toEqual([new BookingCancelled($cancelled->id, $cancelled->eventId, PARTICIPANT_ID, 5_000, $reason)])
            ->and($done->releaseEvents())->toEqual([new BookingDone($done->id, $done->eventId)]);
    });
});
