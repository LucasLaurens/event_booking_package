<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\Payments;

/**
 * Whatever the participant's next step needs (a redirect URL, a client secret), returned to the
 * host and never read nor stored by the package, since it may hold a secret.
 */
final readonly class PaymentHandle
{
    /**
     * @param array<string, string> $values
     */
    public function __construct(
        public array $values = [],
    ) {
    }
}
