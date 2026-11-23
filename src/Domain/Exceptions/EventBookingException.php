<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Exceptions;

use RuntimeException;

/**
 * Every rule the package refuses to break raises a subclass of this one, so a host can catch them all.
 */
abstract class EventBookingException extends RuntimeException
{
}
