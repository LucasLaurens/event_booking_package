<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Payment;

use Throwable;
use LucasLaurens\EventBooking\Domain\Entities\Refund;
use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use LucasLaurens\EventBooking\Application\Ports\{DomainEventDispatcher, IdentityGenerator};
use LucasLaurens\EventBooking\Application\Ports\{PaymentGateway, RefundGateway, TransactionRunner};

/**
 * Called by the host to try a failed refund again. The new refund is stored, then requested once
 * committed, like a refund on cancellation.
 */
final readonly class RetryRefundAction implements RefundMustBeRetried
{
    public function __construct(
        private RefundGateway $refundGateway,
        private PaymentGateway $paymentGateway,
        private TransactionRunner $transactionRunner,
        private IdentityGenerator $identityGenerator,
        private BookingRefunds $bookingRefunds,
        private DomainEventDispatcher $domainEventDispatcher,
    ) {
    }

    /** @throws Throwable */
    public function handle(SystemActor $host, string $refundId): string
    {
        $paymentId = $this->refundGateway->find($refundId)->paymentId;

        $retry = $this->transactionRunner->run(function () use ($refundId, $paymentId): Refund {
            // The payment lock keeps any other refund of it from being stored meanwhile.
            $payment = $this->paymentGateway->findForUpdate($paymentId);
            $retry = $payment->retryRefund(
                $this->identityGenerator->generate(),
                $this->refundGateway->find($refundId),
                $this->refundGateway->findOfPayment($paymentId),
            );
            $this->refundGateway->add($retry);

            return $retry;
        });

        $this->bookingRefunds->requestFromProvider($retry);
        $this->domainEventDispatcher->dispatch(...$retry->releaseEvents());

        return $retry->id;
    }
}
