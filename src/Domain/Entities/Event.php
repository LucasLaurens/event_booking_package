<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Entities;

use DateInterval;
use DateTimeImmutable;
use LucasLaurens\EventBooking\Domain\Actors\Actor;
use LucasLaurens\EventBooking\Domain\ValueObjects\{EventDetails, Money};
use LucasLaurens\EventBooking\Domain\Statuses\{BookingStatus, EventStatus};
use LucasLaurens\EventBooking\Domain\DomainEvents\{EventClosed, EventDone, EventPublished, EventRescheduled};
use LucasLaurens\EventBooking\Domain\Exceptions\{CancellationWindowFrozen, DepositMismatch, EventAlreadyPassed, EventFrozen, EventFullyBooked, EventNotBookable, EventNotYetPassed, InvalidCapacity, InvalidTransition, NotEventOwner, OwnerCannotBook, PastEventNotPublishable, PriceFrozen};

/**
 * Something scheduled at a date that people can book a place on.
 */
final class Event
{
    use RecordsDomainEvents;

    public function __construct(
        public readonly int $id,
        /** Null once the owner was forgotten (ADR 0003). */
        public readonly ?int $ownerId,
        public readonly EventDetails $details,
        private int $remainingSpots,
        private EventStatus $status,
        private string $closingReason,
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

    public function countSpots(): int
    {
        return $this->details->countSpots();
    }

    public function getClosingReason(): string
    {
        return $this->closingReason;
    }

    public function getPrice(): Money
    {
        return $this->details->price;
    }

    public function getDeposit(): Money
    {
        return $this->details->deposit;
    }

    public function asksDeposit(): bool
    {
        return ! $this->details->deposit->isZero();
    }

    public function isDraft(): bool
    {
        return EventStatus::Draft === $this->status;
    }

    public function isOwnedBy(Actor $actor): bool
    {
        return $actor->isUser($this->ownerId);
    }

    /**
     * A draft is the owner's work in progress; once published, everyone may see it.
     */
    public function isVisibleTo(Actor $actor): bool
    {
        return ! $this->isDraft() || $this->isOwnedBy($actor);
    }

    public function canBeBookedBy(Actor $actor): bool
    {
        return ! $this->isOwnedBy($actor);
    }

    public function hasStarted(DateTimeImmutable $now): bool
    {
        return $this->details->scheduledAt <= $now;
    }

    /**
     * An event is done at the end of its day, so a late-running evening still counts as the event.
     */
    public function isDayOver(DateTimeImmutable $now): bool
    {
        return $now >= $this->details->scheduledAt->setTime(0, 0)->add(new DateInterval('P1D'));
    }

    /**
     * Published and its day not over yet: closing it still refunds its participants.
     */
    public function isUpcoming(DateTimeImmutable $now): bool
    {
        return EventStatus::Published === $this->status && ! $this->isDayOver($now);
    }

    /**
     * Inside the window, a participant who cancels keeps no refund of what they paid.
     */
    public function isWithinCancellationWindow(DateTimeImmutable $now): bool
    {
        return $now >= $this->details->scheduledAt->sub(new DateInterval(sprintf('PT%dH', $this->details->cancellationWindowHours)));
    }

    public function ensureManagedBy(Actor $actor): void
    {
        if (! $this->isOwnedBy($actor)) {
            throw NotEventOwner::forEvent($this->id);
        }
    }

    /**
     * The system or the owner finish an event and its bookings.
     */
    public function ensureFinishableBy(Actor $actor): void
    {
        if (! $actor->isSystem() && ! $this->isOwnedBy($actor)) {
            throw NotEventOwner::forEvent($this->id);
        }
    }

    public function ensureDepositIs(Money $paid): void
    {
        if (! $paid->equals($this->details->deposit)) {
            throw DepositMismatch::forEvent($this->id, $this->details->deposit->cents, $paid->cents);
        }
    }

    public function computeBalanceAfter(Money $paid): Money
    {
        return $this->details->price->subtract($paid);
    }

    /**
     * An unpaid booking holds its spot until the pending expiry runs out, and never beyond the event start.
     */
    public function computePendingDeadlineFor(DateTimeImmutable $bookedAt): DateTimeImmutable
    {
        return min(
            $bookedAt->add(new DateInterval(sprintf('PT%dH', $this->details->pendingExpiryHours))),
            $this->details->scheduledAt,
        );
    }

    public function resolveInitialBookingStatus(): BookingStatus
    {
        return $this->details->deposit->isZero() ? BookingStatus::Active : BookingStatus::Pending;
    }

    public function publish(Actor $by, DateTimeImmutable $now): void
    {
        $this->ensureManagedBy($by);

        if ($this->hasStarted($now)) {
            throw PastEventNotPublishable::forEvent($this->id);
        }

        $this->transitionTo(EventStatus::Published);
        $this->recordEvent(new EventPublished($this->id));
    }

    public function close(Actor $by, string $reason): void
    {
        $this->ensureManagedBy($by);
        $this->transitionTo(EventStatus::Closed);
        $this->closingReason = $reason;
        $this->recordEvent(new EventClosed($this->id));
    }

    public function finish(Actor $by, DateTimeImmutable $now): void
    {
        $this->ensureFinishableBy($by);

        if (! $this->status->canTransitionTo(EventStatus::Done)) {
            throw InvalidTransition::forEvent($this->id, $this->status->value, EventStatus::Done->value);
        }

        if (! $this->isDayOver($now)) {
            throw EventNotYetPassed::forEvent($this->id);
        }

        $this->transitionTo(EventStatus::Done);
        $this->recordEvent(new EventDone($this->id));
    }

    /**
     * The event as the owner revised it. Final events are frozen; once someone booked, the price is too.
     */
    public function revise(Actor $by, EventDetails $details, DateTimeImmutable $now): self
    {
        $this->ensureManagedBy($by);

        if ($this->status->isFinal()) {
            throw EventFrozen::forEvent($this->id, $this->status->value);
        }

        $details->ensureScheduledAfter($now);
        $takenSpots = $this->countTakenSpots();
        $this->ensureRevisionKeepsBookings($details, $takenSpots);

        $revised = new self(
            id: $this->id,
            ownerId: $this->ownerId,
            details: $details,
            remainingSpots: $details->capacity->spots - $takenSpots,
            status: $this->status,
            closingReason: $this->closingReason,
        );

        if ($revised->hasBeenRescheduledFrom($this)) {
            $revised->recordEvent(new EventRescheduled($this->id));
        }

        return $revised;
    }

    /**
     * Takes one spot for a participant; resolveInitialBookingStatus() says how their booking starts.
     */
    public function reserveSpotFor(Actor $participant, DateTimeImmutable $now): void
    {
        if (! $this->canBeBookedBy($participant)) {
            throw OwnerCannotBook::forEvent($this->id);
        }

        if (EventStatus::Published !== $this->status) {
            throw EventNotBookable::becauseNotPublished($this->id);
        }

        if ($this->hasStarted($now)) {
            throw EventAlreadyPassed::forEvent($this->id);
        }

        if (0 === $this->remainingSpots) {
            throw EventFullyBooked::forEvent($this->id);
        }

        --$this->remainingSpots;
    }

    /**
     * Every cancellation gives the spot back to the event.
     */
    public function cancelBooking(Booking $booking, Actor $by, DateTimeImmutable $now, string $reason): void
    {
        $booking->cancel($by, $this, $now, $reason);
        $this->releaseSpot();
    }

    public function expireUnpaidBooking(Booking $booking): void
    {
        $booking->cancelUnpaid(Booking::EXPIRY_REASON);
        $this->releaseSpot();
    }

    /**
     * Participants of a published event must hear about a new date; a draft has none yet.
     */
    private function hasBeenRescheduledFrom(self $previous): bool
    {
        return EventStatus::Published === $this->status
            && $this->details->scheduledAt->getTimestamp() !== $previous->details->scheduledAt->getTimestamp();
    }

    private function countTakenSpots(): int
    {
        return $this->countSpots() - $this->remainingSpots;
    }

    private function ensureRevisionKeepsBookings(EventDetails $details, int $takenSpots): void
    {
        $changesPrice = ! $details->price->equals($this->details->price) || ! $details->deposit->equals($this->details->deposit);

        if ($takenSpots > 0 && $changesPrice) {
            throw PriceFrozen::forEvent($this->id);
        }

        if ($takenSpots > 0 && $details->cancellationWindowHours !== $this->details->cancellationWindowHours) {
            throw CancellationWindowFrozen::forEvent($this->id);
        }

        if ($details->capacity->spots < $takenSpots) {
            throw InvalidCapacity::becauseBelowBookings($details->capacity->spots, $takenSpots);
        }
    }

    private function releaseSpot(): void
    {
        $this->remainingSpots = min($this->remainingSpots + 1, $this->countSpots());
    }

    private function transitionTo(EventStatus $target): void
    {
        if (! $this->status->canTransitionTo($target)) {
            throw InvalidTransition::forEvent($this->id, $this->status->value, $target->value);
        }

        $this->status = $target;
    }

    /**
     * The same day rule as isDayOver(), as a bound to query by: an event scheduled before it has its day over.
     */
    public static function computeDayOverBound(DateTimeImmutable $now): DateTimeImmutable
    {
        return $now->setTime(0, 0);
    }
}
