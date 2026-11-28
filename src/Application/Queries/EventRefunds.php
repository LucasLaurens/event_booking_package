<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\Queries;

/**
 * Where the refunds of one event stand, for its owner to follow once it is closed.
 */
final readonly class EventRefunds
{
    public function __construct(
        public RefundTally $pending,
        public RefundTally $succeeded,
        public RefundTally $failed,
    ) {
    }
}
