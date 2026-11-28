<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\Queries;

/**
 * How many refunds share one status, and how much they hand back in total.
 */
final readonly class RefundTally
{
    public function __construct(
        public int $count,
        public int $amountCents,
    ) {
    }
}
