<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\ValueObjects;

use DateTimeImmutable;
use LucasLaurens\EventBooking\Domain\Exceptions\{InvalidAmount, InvalidEventDetails, ScheduleInPast};

/**
 * Everything an owner sets on an event, checked as a whole: the details are only valid together.
 */
final readonly class EventDetails
{
    public const NAME_MIN_LENGTH = 3;

    public const NAME_MAX_LENGTH = 255;

    public const TEXT_MAX_LENGTH = 255;

    public const MIN_CANCELLATION_WINDOW_HOURS = 0;

    public const MIN_PENDING_EXPIRY_HOURS = 1;

    /** One year: a longer delay means nothing for a booking and only risks overflowing the date arithmetic. */
    public const MAX_CANCELLATION_WINDOW_HOURS = 8_760;

    public const MAX_PENDING_EXPIRY_HOURS = 8_760;

    public function __construct(
        public string $name,
        public string $description,
        public string $location,
        public DateTimeImmutable $scheduledAt,
        public Money $price,
        public Money $deposit,
        public Capacity $capacity,
        public int $cancellationWindowHours,
        public int $pendingExpiryHours,
    ) {
        $nameLength = mb_strlen($name);

        if ($nameLength < self::NAME_MIN_LENGTH || $nameLength > self::NAME_MAX_LENGTH) {
            throw InvalidEventDetails::becauseNameLength($nameLength, self::NAME_MIN_LENGTH, self::NAME_MAX_LENGTH);
        }

        if (mb_strlen($description) > self::TEXT_MAX_LENGTH) {
            throw InvalidEventDetails::becauseTextTooLong('description', self::TEXT_MAX_LENGTH);
        }

        if (mb_strlen($location) > self::TEXT_MAX_LENGTH) {
            throw InvalidEventDetails::becauseTextTooLong('location', self::TEXT_MAX_LENGTH);
        }

        if ($cancellationWindowHours < self::MIN_CANCELLATION_WINDOW_HOURS) {
            throw InvalidEventDetails::becauseNegativeWindow($cancellationWindowHours);
        }

        if ($cancellationWindowHours > self::MAX_CANCELLATION_WINDOW_HOURS) {
            throw InvalidEventDetails::becauseWindowTooLong($cancellationWindowHours, self::MAX_CANCELLATION_WINDOW_HOURS);
        }

        if ($pendingExpiryHours < self::MIN_PENDING_EXPIRY_HOURS) {
            throw InvalidEventDetails::becausePendingExpiryTooShort($pendingExpiryHours, self::MIN_PENDING_EXPIRY_HOURS);
        }

        if ($pendingExpiryHours > self::MAX_PENDING_EXPIRY_HOURS) {
            throw InvalidEventDetails::becausePendingExpiryTooLong($pendingExpiryHours, self::MAX_PENDING_EXPIRY_HOURS);
        }

        if ($deposit->isGreaterThan($price)) {
            throw InvalidAmount::becauseDepositAbovePrice($deposit->cents, $price->cents);
        }
    }

    public function countSpots(): int
    {
        return $this->capacity->spots;
    }

    public function ensureScheduledAfter(DateTimeImmutable $now): void
    {
        if ($this->scheduledAt <= $now) {
            throw ScheduleInPast::forEvent();
        }
    }
}
