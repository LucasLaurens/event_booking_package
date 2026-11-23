<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Entities;

use DateTimeImmutable;
use LucasLaurens\EventBooking\Domain\ValueObjects\Money;
use LucasLaurens\EventBooking\Domain\States\BookingStatus;
use LucasLaurens\EventBooking\Domain\Exceptions\{EventNotYetPassed, InvalidTransition};

/**
 * One participant's reservation on one event.
 */
final class Booking
{
    public function __construct(
        public readonly int $id,
        public readonly int $eventId,
        public readonly int $userId,
        public readonly Money $total,
        public readonly Money $balance,
        private BookingStatus $status,
    ) {
    }

    public function getStatus(): BookingStatus
    {
        return $this->status;
    }

    public function cancel(): void
    {
        $this->transitionTo(BookingStatus::Cancelled);
    }

    public function finish(Event $event, DateTimeImmutable $now): void
    {
        if (! $event->hasTakenPlace($now)) {
            throw EventNotYetPassed::forBooking($this->id);
        }

        $this->transitionTo(BookingStatus::Done);
    }

    private function transitionTo(BookingStatus $target): void
    {
        if (! $this->status->canTransitionTo($target)) {
            throw InvalidTransition::forBooking($this->id, $this->status->value, $target->value);
        }

        $this->status = $target;
    }
}
