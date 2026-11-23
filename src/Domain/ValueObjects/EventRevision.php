<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\ValueObjects;

use DateTimeImmutable;
use LucasLaurens\EventBooking\Domain\Exceptions\{InvalidAmount, InvalidEventDetails, ScheduleInPast};

/**
 * Everything an owner sets on an event, checked as a whole: the details are only valid together.
 */
final readonly class EventRevision
{
    public const NAME_MIN_LENGTH = 3;

    public const NAME_MAX_LENGTH = 255;

    public const TEXT_MAX_LENGTH = 255;

    public const MIN_CANCELLATION_WINDOW_HOURS = 0;

    public function __construct(
        public string $name,
        public string $description,
        public string $location,
        public DateTimeImmutable $scheduledAt,
        public Money $price,
        public Money $deposit,
        public Capacity $capacity,
        public int $cancellationWindowHours,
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

        if ($deposit->isGreaterThan($price)) {
            throw InvalidAmount::becauseDepositAbovePrice($deposit->cents, $price->cents);
        }
    }

    public function ensureScheduledAfter(DateTimeImmutable $now): void
    {
        if ($this->scheduledAt <= $now) {
            throw ScheduleInPast::forNewEvent();
        }
    }
}
