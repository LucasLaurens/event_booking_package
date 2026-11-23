<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Entities;

use DateInterval;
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
    public const EXPIRY_REASON = 'The deposit was not paid in time.';

    public function __construct(
        public readonly int $id,
        public readonly int $eventId,
        /** Null once the participant was forgotten (ADR 0003). */
        public readonly ?int $userId,
        private Money $total,
        private Money $balance,
        private BookingStatus $status,
        private string $cancellationReason,
        private Money $refundDue,
        public readonly DateTimeImmutable $createdAt,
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

    public function getCancellationReason(): string
    {
        return $this->cancellationReason;
    }

    /**
     * What the host owes the participant once the booking is cancelled.
     */
    public function getRefundDue(): Money
    {
        return $this->refundDue;
    }

    /**
     * The participant and the owner of the event are the two parties to a booking.
     */
    public function involves(Actor $actor, Event $event): bool
    {
        return $actor->isUser($this->userId) || $event->isOwnedBy($actor);
    }

    public function cancel(Actor $by, Event $event, DateTimeImmutable $now, string $reason): void
    {
        if (! $this->involves($by, $event)) {
            throw NotBookingParty::forBooking($this->id);
        }

        $this->transitionTo(BookingStatus::Cancelled);
        $this->cancellationReason = $reason;
        $this->refundDue = $this->isLateCancellationBy($by, $event, $now) ? Money::zero() : $this->total;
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

    /**
     * An unpaid booking holds its spot until its pending expiry runs out, and never beyond the event start.
     */
    public function isOverdue(Event $event, DateTimeImmutable $now): bool
    {
        if (BookingStatus::Pending !== $this->status) {
            return false;
        }

        $expiresAt = min(
            $this->createdAt->add(new DateInterval(sprintf('PT%dH', $event->pendingExpiryHours))),
            $event->scheduledAt,
        );

        return $now >= $expiresAt;
    }

    /**
     * Cancels a booking nobody paid for: nothing to refund.
     */
    public function cancelUnpaid(string $reason): void
    {
        if (BookingStatus::Pending !== $this->status) {
            throw InvalidTransition::forBooking($this->id, $this->status->value, BookingStatus::Cancelled->value);
        }

        $this->transitionTo(BookingStatus::Cancelled);
        $this->cancellationReason = $reason;
        $this->refundDue = Money::zero();
    }

    /**
     * A participant cancelling inside the window keeps no refund; an owner always refunds.
     */
    private function isLateCancellationBy(Actor $by, Event $event, DateTimeImmutable $now): bool
    {
        return $by->isUser($this->userId) && $event->isWithinCancellationWindow($now);
    }

    private function transitionTo(BookingStatus $target): void
    {
        if (! $this->status->canTransitionTo($target)) {
            throw InvalidTransition::forBooking($this->id, $this->status->value, $target->value);
        }

        $this->status = $target;
    }
}
