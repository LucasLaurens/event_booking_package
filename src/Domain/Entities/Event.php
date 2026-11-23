<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Entities;

use DateInterval;
use DateTimeImmutable;
use LucasLaurens\EventBooking\Domain\Actors\Actor;
use LucasLaurens\EventBooking\Domain\States\{BookingStatus, EventStatus};
use LucasLaurens\EventBooking\Domain\ValueObjects\{Capacity, EventRevision, Money};
use LucasLaurens\EventBooking\Domain\Exceptions\{EventAlreadyPassed, EventFrozen, EventFullyBooked, EventNotBookable, EventNotYetPassed, InvalidCapacity, InvalidTransition, NotEventOwner, OwnerCannotBook, PastEventNotPublishable, PriceFrozen, ScheduleInPast};

/**
 * Something scheduled at a date that people can book a place on.
 */
final class Event
{
    public function __construct(
        public readonly int $id,
        /** Null once the owner was forgotten (ADR 0003). */
        public readonly ?int $ownerId,
        public readonly string $name,
        public readonly string $description,
        public readonly string $location,
        public readonly DateTimeImmutable $scheduledAt,
        public readonly Money $price,
        public readonly Money $deposit,
        public readonly Capacity $capacity,
        private int $remainingSpots,
        private EventStatus $status,
        public readonly int $cancellationWindowHours,
        private string $closingReason,
        public readonly int $pendingExpiryHours,
    ) {
    }

    public function getStatus(): EventStatus
    {
        return $this->status;
    }

    public function getRemainingSpots(): int
    {
        return $this->remainingSpots;
    }

    public function isOwnedBy(Actor $actor): bool
    {
        return $actor->isUser($this->ownerId);
    }

    public function ensureManagedBy(Actor $actor): void
    {
        if (! $this->isOwnedBy($actor)) {
            throw NotEventOwner::forEvent($this->id);
        }
    }

    public function publish(Actor $by, DateTimeImmutable $now): void
    {
        $this->ensureManagedBy($by);

        if ($this->scheduledAt <= $now) {
            throw PastEventNotPublishable::forEvent($this->id);
        }

        $this->transitionTo(EventStatus::Published);
    }

    /**
     * An event is done at the end of its day, so a late-running evening still counts as the event.
     */
    public function isDayOver(DateTimeImmutable $now): bool
    {
        return $now >= $this->scheduledAt->setTime(0, 0)->add(new DateInterval('P1D'));
    }

    public function finish(Actor $by, DateTimeImmutable $now): void
    {
        if (! $by->isSystem() && ! $this->isOwnedBy($by)) {
            throw NotEventOwner::forEvent($this->id);
        }

        if (! $this->status->canTransitionTo(EventStatus::Done)) {
            throw InvalidTransition::forEvent($this->id, $this->status->value, EventStatus::Done->value);
        }

        if (! $this->isDayOver($now)) {
            throw EventNotYetPassed::forEvent($this->id);
        }

        $this->transitionTo(EventStatus::Done);
    }

    /**
     * The event as the owner revised it. Closed and done events are frozen; once someone booked, the price is too.
     */
    public function revise(Actor $by, EventRevision $revision, DateTimeImmutable $now): self
    {
        $this->ensureManagedBy($by);

        if (EventStatus::Closed === $this->status || EventStatus::Done === $this->status) {
            throw EventFrozen::forEvent($this->id, $this->status->value);
        }

        if ($revision->scheduledAt <= $now) {
            throw ScheduleInPast::forEvent($this->id);
        }

        $takenSpots = $this->capacity->spots - $this->remainingSpots;

        if ($takenSpots > 0 && (! $revision->price->equals($this->price) || ! $revision->deposit->equals($this->deposit))) {
            throw PriceFrozen::forEvent($this->id);
        }

        if ($revision->capacity->spots < $takenSpots) {
            throw InvalidCapacity::becauseBelowBookings($revision->capacity->spots, $takenSpots);
        }

        return new self(
            id: $this->id,
            ownerId: $this->ownerId,
            name: $revision->name,
            description: $revision->description,
            location: $revision->location,
            scheduledAt: $revision->scheduledAt,
            price: $revision->price,
            deposit: $revision->deposit,
            capacity: $revision->capacity,
            remainingSpots: $revision->capacity->spots - $takenSpots,
            status: $this->status,
            cancellationWindowHours: $revision->cancellationWindowHours,
            closingReason: $this->closingReason,
            pendingExpiryHours: $revision->pendingExpiryHours,
        );
    }

    /**
     * Participants of a published event must hear about a new date; a draft has none yet.
     */
    public function hasBeenRescheduledFrom(self $previous): bool
    {
        return EventStatus::Published === $this->status
            && $this->scheduledAt->getTimestamp() !== $previous->scheduledAt->getTimestamp();
    }

    public function getClosingReason(): string
    {
        return $this->closingReason;
    }

    public function close(Actor $by, string $reason): void
    {
        $this->ensureManagedBy($by);
        $this->transitionTo(EventStatus::Closed);
        $this->closingReason = $reason;
    }

    public function releaseSpot(): void
    {
        $this->remainingSpots = min($this->remainingSpots + 1, $this->capacity->spots);
    }

    /**
     * Inside the window, a participant who cancels keeps no refund of what they paid.
     */
    public function isWithinCancellationWindow(DateTimeImmutable $now): bool
    {
        return $now >= $this->scheduledAt->sub(new DateInterval(sprintf('PT%dH', $this->cancellationWindowHours)));
    }

    /**
     * Takes one spot for a participant, and says in which state their booking starts.
     */
    public function reserveSpotFor(Actor $participant, DateTimeImmutable $now): BookingStatus
    {
        if ($this->isOwnedBy($participant)) {
            throw OwnerCannotBook::forEvent($this->id);
        }

        if (EventStatus::Published !== $this->status) {
            throw EventNotBookable::becauseNotPublished($this->id);
        }

        if ($this->scheduledAt <= $now) {
            throw EventAlreadyPassed::forBooking($this->id);
        }

        if (0 === $this->remainingSpots) {
            throw EventFullyBooked::forEvent($this->id);
        }

        --$this->remainingSpots;

        return $this->deposit->isZero() ? BookingStatus::Active : BookingStatus::Pending;
    }

    public function computeBalanceAfter(Money $paid): Money
    {
        return $this->price->subtract($paid);
    }

    public function hasTakenPlace(DateTimeImmutable $now): bool
    {
        return $this->scheduledAt <= $now;
    }

    private function transitionTo(EventStatus $target): void
    {
        if (! $this->status->canTransitionTo($target)) {
            throw InvalidTransition::forEvent($this->id, $this->status->value, $target->value);
        }

        $this->status = $target;
    }
}
