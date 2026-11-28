<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Payment;

use Throwable;
use LucasLaurens\EventBooking\Domain\Entities\Payment;
use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use LucasLaurens\EventBooking\Application\Ports\{Clock, DomainEventDispatcher, PaymentGateway, TransactionRunner};

/**
 * Marks failed, as abandoned, every pending payment whose booking no longer waits for it, each in its
 * own transaction. No provider call: a success it reports later still applies.
 */
final readonly class AbandonStalePaymentsAction implements StalePaymentsMustBeAbandoned
{
    public function __construct(
        private PaymentGateway $paymentGateway,
        private TransactionRunner $transactionRunner,
        private Clock $clock,
        private DomainEventDispatcher $domainEventDispatcher,
    ) {
    }

    /** @throws Throwable */
    public function handle(SystemActor $system): int
    {
        $abandonedCount = 0;

        foreach ($this->paymentGateway->findPendingPaymentIdsNoLongerAwaited() as $paymentId) {
            $abandoned = $this->transactionRunner->run(fn (): ?Payment => $this->abandonIfPending($paymentId));

            if ($abandoned instanceof Payment) {
                $this->domainEventDispatcher->dispatch(...$abandoned->releaseEvents());
                ++$abandonedCount;
            }
        }

        return $abandonedCount;
    }

    /**
     * Null when a report settled the payment meanwhile. The booking is not locked: once no longer
     * pending it never becomes pending again.
     */
    private function abandonIfPending(string $paymentId): ?Payment
    {
        $payment = $this->paymentGateway->findForUpdate($paymentId);

        if (! $payment->isPending()) {
            return null;
        }

        $payment->abandon($this->clock->now());
        $this->paymentGateway->save($payment);

        return $payment;
    }
}
