<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Payment;

use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use LucasLaurens\EventBooking\Application\Ports\RefundGateway;

/**
 * Asks the provider again, under the same id, for every pending refund it has not accepted yet: the
 * refunds table is the outbox (ADR 0005), the port never refunds twice for one id.
 */
final readonly class RequestUnsentRefundsAction implements UnsentRefundsMustBeRequested
{
    public function __construct(
        private RefundGateway $refundGateway,
        private BookingRefunds $bookingRefunds,
    ) {
    }

    public function handle(SystemActor $system): int
    {
        $requestedCount = 0;

        foreach ($this->refundGateway->findUnsent() as $refund) {
            $this->bookingRefunds->requestFromProvider($refund);

            if (null !== $refund->getRequestedAt()) {
                ++$requestedCount;
            }
        }

        return $requestedCount;
    }
}
