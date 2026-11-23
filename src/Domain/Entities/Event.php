<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Entities;

use DateTimeImmutable;
use LucasLaurens\EventBooking\Domain\ValueObjects\{Capacity, Money};
use LucasLaurens\EventBooking\Domain\States\{BookingStatus, EventStatus};
use LucasLaurens\EventBooking\Domain\Exceptions\{DepositMismatch, EventAlreadyPassed, EventFullyBooked, EventNotBookable, InvalidTransition};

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

    public function publish(): void
    {
        $this->transitionTo(EventStatus::Published);
    }

    public function close(): void
    {
        $this->transitionTo(EventStatus::Closed);
    }

    /**
     * Takes one spot for a participant who paid $paid, and says in which state their booking starts.
     */
    public function reserveSpotFor(Money $paid, DateTimeImmutable $today): BookingStatus
    {
        if (EventStatus::Published !== $this->status) {
            throw EventNotBookable::becauseNotPublished($this->id);
        }

        if ($this->scheduledAt <= $today->setTime(0, 0)) {
            throw EventAlreadyPassed::forBooking($this->id);
        }

        if (0 === $this->remainingSpots) {
            throw EventFullyBooked::forEvent($this->id);
        }

        if (! $paid->isZero() && ! $paid->equals($this->deposit)) {
            throw DepositMismatch::forEvent($this->id, $this->deposit->cents, $paid->cents);
        }

        --$this->remainingSpots;

        return $paid->isZero() ? BookingStatus::Pending : BookingStatus::Active;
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
