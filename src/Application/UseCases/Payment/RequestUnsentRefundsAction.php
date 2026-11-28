<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Payment;

use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use LucasLaurens\EventBooking\Application\Ports\RefundGateway;

/**
 * Asks the provider again, under the same id, for the pending refunds it has not accepted yet: the
 * refunds table is the outbox (ADR 0005), the port never refunds twice for one id. One run asks for at
 * most BATCH_SIZE of them, oldest first: O(BATCH_SIZE) provider calls, the rest wait for the next run.
 */
final readonly class RequestUnsentRefundsAction implements UnsentRefundsMustBeRequested
{
    /** Keeps one run short, whatever the backlog a provider outage left. */
    public const BATCH_SIZE = 100;

    public function __construct(
        private RefundGateway $refundGateway,
        private BookingRefunds $bookingRefunds,
    ) {
    }

    public function handle(SystemActor $system): int
    {
        $requestedCount = 0;

        foreach ($this->refundGateway->findUnsent(self::BATCH_SIZE) as $refund) {
            if ($this->bookingRefunds->requestFromProvider($refund)) {
                ++$requestedCount;
            }
        }

        return $requestedCount;
    }
}
