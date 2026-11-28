<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Identity;

use Illuminate\Support\Str;
use LucasLaurens\EventBooking\Application\Ports\IdentityGenerator;

/**
 * UUIDv7: time-ordered, so primary key indexes stay compact, and random enough not to be guessed.
 */
final readonly class UuidIdentityGenerator implements IdentityGenerator
{
    public function generate(): string
    {
        return (string) Str::uuid7();
    }
}
