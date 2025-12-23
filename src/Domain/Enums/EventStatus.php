<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Enums;

enum EventStatus: int
{
    case DRAFT = 0;
    case ACTIVE = 1;
    case DONE = 2;
    case CANCELLED = 3;
}
