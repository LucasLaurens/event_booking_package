<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Tests\Fixtures;

use LucasLaurens\EventBooking\Application\Ports\IdentityGenerator;

/**
 * Always hands out the same id, so a test knows in advance which one a new record gets.
 */
final readonly class FixedIdentityGenerator implements IdentityGenerator
{
    public function __construct(
        private string $id,
    ) {
    }

    public function generate(): string
    {
        return $this->id;
    }
}
