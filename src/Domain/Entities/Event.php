<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Entities;

use DateTimeImmutable;
use LucasLaurens\EventBooking\Domain\Actors\Actor;
use LucasLaurens\EventBooking\Domain\ValueObjects\{Capacity, Money};
use LucasLaurens\EventBooking\Domain\States\{BookingStatus, EventStatus};
use LucasLaurens\EventBooking\Domain\Exceptions\{EventAlreadyPassed, EventFullyBooked, EventNotBookable, InvalidTransition, NotEventOwner, OwnerCannotBook};

/**
 * Something scheduled at a date that people can book a place on.
 */
final class Event
{
    public function __construct(
        public readonly int $id,
        public readonly int $ownerId,
        public readonly string $name,
        public readonly string $description,
        public readonly string $location,
        public readonly DateTimeImmutable $scheduledAt,
        public readonly Money $price,
        public readonly Money $deposit,
        public readonly Capacity $capacity,
        private int $remainingSpots,
        private EventStatus $status,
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

    public function publish(Actor $by): void
    {
        $this->ensureManagedBy($by);
        $this->transitionTo(EventStatus::Published);
    }

    public function close(Actor $by): void
    {
        $this->ensureManagedBy($by);
        $this->transitionTo(EventStatus::Closed);
    }

    /**
     * Takes one spot for a participant, and says in which state their booking starts.
     */
    public function reserveSpotFor(Actor $participant, DateTimeImmutable $today): BookingStatus
    {
        if ($this->isOwnedBy($participant)) {
            throw OwnerCannotBook::forEvent($this->id);
        }

        if (EventStatus::Published !== $this->status) {
            throw EventNotBookable::becauseNotPublished($this->id);
        }

        if ($this->scheduledAt <= $today->setTime(0, 0)) {
            throw EventAlreadyPassed::forBooking($this->id);
        }

        if (0 === $this->remainingSpots) {
            throw EventFullyBooked::forEvent($this->id);
        }

        --$this->remainingSpots;

        return BookingStatus::Pending;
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
