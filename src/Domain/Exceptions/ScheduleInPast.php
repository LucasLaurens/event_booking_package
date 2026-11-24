<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Exceptions;

final class ScheduleInPast extends EventBookingException
{
    public static function forEvent(): self
    {
        return new self('An event cannot be scheduled in the past.');
    }
}
