<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Entities;

use DateTimeImmutable;
use LucasLaurens\EventBooking\Domain\Actors\Actor;
use LucasLaurens\EventBooking\Domain\ValueObjects\Money;
use LucasLaurens\EventBooking\Domain\Statuses\BookingStatus;
use LucasLaurens\EventBooking\Domain\DomainEvents\{BookingActivated, BookingCancelled, BookingDone};
use LucasLaurens\EventBooking\Domain\Exceptions\{EventNotYetPassed, InvalidTransition, NotBookingParticipant, NotBookingParty, PaymentNotStartable};

/**
 * One participant's reservation on one event.
 */
final class Booking
{
    use RecordsDomainEvents;

    public const EXPIRY_REASON = 'The deposit was not paid in time.';

    public function __construct(
        public readonly int $id,
        public readonly int $eventId,
        /** Null once the participant was forgotten (ADR 0003). */
        public readonly ?int $userId,
        private Money $amountPaid,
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

    public function getAmountPaid(): Money
    {
        return $this->amountPaid;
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
    public function isPartyTo(Actor $actor, Event $event): bool
    {
        return $actor->isUser($this->userId) || $event->isOwnedBy($actor);
    }

    public function cancel(Actor $by, Event $event, DateTimeImmutable $now, string $reason): void
    {
        if (! $this->isPartyTo($by, $event)) {
            throw NotBookingParty::forBooking($this->id);
        }

        $this->transitionTo(BookingStatus::Cancelled);
        $this->cancellationReason = $reason;
        $this->refundDue = $this->isLateCancellationBy($by, $event, $now) ? Money::zero() : $this->amountPaid;
        $this->recordCancellation();
    }

    public function finish(Actor $by, Event $event, DateTimeImmutable $now): void
    {
        $event->ensureFinishableBy($by);

        if (! $event->hasStarted($now)) {
            throw EventNotYetPassed::forBooking($this->id);
        }

        $this->transitionTo(BookingStatus::Done);
        $this->recordEvent(new BookingDone($this->id, $this->eventId));
    }

    public function recordDepositPayment(Money $paid, Event $event): void
    {
        $event->ensureDepositIs($paid);
        $this->transitionTo(BookingStatus::Active);
        $this->amountPaid = $paid;
        $this->balance = $event->computeBalanceAfter($paid);
        $this->recordEvent(new BookingActivated($this->id, $this->eventId));
    }

    /**
     * An unpaid booking holds its spot until its pending expiry runs out, and never beyond the event start.
     */
    public function isOverdue(Event $event, DateTimeImmutable $now): bool
    {
        return BookingStatus::Pending === $this->status
            && $now >= $event->computePendingDeadlineFor($this->createdAt);
    }

    /**
     * Only the participant pays, while the booking still waits for the deposit its event asks.
     */
    public function ensureDepositPayableBy(Actor $by, Event $event, DateTimeImmutable $now): void
    {
        if (! $by->isUser($this->userId)) {
            throw NotBookingParticipant::forBooking($this->id);
        }

        if (BookingStatus::Pending !== $this->status) {
            throw PaymentNotStartable::becauseBookingNotPending($this->id, $this->status->value);
        }

        if ($this->isOverdue($event, $now)) {
            throw PaymentNotStartable::becauseBookingExpired($this->id);
        }

        if (! $event->asksDeposit()) {
            throw PaymentNotStartable::becauseNoDepositAsked($event->id);
        }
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
        $this->recordCancellation();
    }

    /**
     * A participant cancelling inside the window keeps no refund; an owner always refunds.
     */
    private function isLateCancellationBy(Actor $by, Event $event, DateTimeImmutable $now): bool
    {
        return $by->isUser($this->userId) && $event->isWithinCancellationWindow($now);
    }

    private function recordCancellation(): void
    {
        $this->recordEvent(new BookingCancelled(
            bookingId: $this->id,
            eventId: $this->eventId,
            userId: $this->userId,
            refundDueCents: $this->refundDue->cents,
            reason: $this->cancellationReason,
        ));
    }

    private function transitionTo(BookingStatus $target): void
    {
        if (! $this->status->canTransitionTo($target)) {
            throw InvalidTransition::forBooking($this->id, $this->status->value, $target->value);
        }

        $this->status = $target;
    }
}
