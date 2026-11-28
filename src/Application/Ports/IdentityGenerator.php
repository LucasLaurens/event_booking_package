<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\Ports;

/**
 * Hands out the ids of records the package names itself before storing them: time-ordered,
 * unguessable UUIDs.
 *
 * @internal
 */
interface IdentityGenerator
{
    public function generate(): string;
}
