<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Entities;

use DateTimeImmutable;
use LucasLaurens\EventBooking\Domain\Actors\Actor;
use LucasLaurens\EventBooking\Domain\ValueObjects\Money;
use LucasLaurens\EventBooking\Domain\States\BookingStatus;
use LucasLaurens\EventBooking\Domain\Exceptions\{DepositMismatch, EventNotYetPassed, InvalidTransition, NotBookingParty, NotEventOwner};

/**
 * One participant's reservation on one event.
 */
final class Booking
{
    public function __construct(
        public readonly int $id,
        public readonly int $eventId,
        public readonly int $userId,
        private Money $total,
        private Money $balance,
        private BookingStatus $status,
    ) {
    }

    public function getStatus(): BookingStatus
    {
        return $this->status;
    }

    public function getTotal(): Money
    {
        return $this->total;
    }

    public function getBalance(): Money
    {
        return $this->balance;
    }

    /**
     * The participant and the owner of the event are the two parties to a booking.
     */
    public function involves(Actor $actor, Event $event): bool
    {
        return $actor->isUser($this->userId) || $event->isOwnedBy($actor);
    }

    public function cancel(Actor $by, Event $event): void
    {
        if (! $this->involves($by, $event)) {
            throw NotBookingParty::forBooking($this->id);
        }

        $this->transitionTo(BookingStatus::Cancelled);
    }

    public function finish(Actor $by, Event $event, DateTimeImmutable $now): void
    {
        if (! $by->isSystem() && ! $event->isOwnedBy($by)) {
            throw NotEventOwner::forEvent($event->id);
        }

        if (! $event->hasTakenPlace($now)) {
            throw EventNotYetPassed::forBooking($this->id);
        }

        $this->transitionTo(BookingStatus::Done);
    }

    public function recordDepositPayment(Money $paid, Event $event): void
    {
        if (! $paid->equals($event->deposit)) {
            throw DepositMismatch::forEvent($event->id, $event->deposit->cents, $paid->cents);
        }

        $this->transitionTo(BookingStatus::Active);
        $this->total = $paid;
        $this->balance = $event->computeBalanceAfter($paid);
    }

    private function transitionTo(BookingStatus $target): void
    {
        if (! $this->status->canTransitionTo($target)) {
            throw InvalidTransition::forBooking($this->id, $this->status->value, $target->value);
        }

        $this->status = $target;
    }
}
