<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Payment;

use Throwable;
use LucasLaurens\EventBooking\Domain\Entities\Payment;
use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use LucasLaurens\EventBooking\Domain\ValueObjects\PaymentFailureReason;
use LucasLaurens\EventBooking\Application\Ports\{Clock, DomainEventDispatcher, PaymentGateway, TransactionRunner};

/**
 * Called by the host once its provider reports a payment will bring no money.
 */
final readonly class FailPaymentAction implements PaymentMustBeFailed
{
    public function __construct(
        private PaymentGateway $paymentGateway,
        private TransactionRunner $transactionRunner,
        private Clock $clock,
        private DomainEventDispatcher $domainEventDispatcher,
    ) {
    }

    /** @throws Throwable */
    public function handle(SystemActor $host, string $paymentId, PaymentFailureReason $reason, string $rawMessage, ?string $providerReference = null): void
    {
        $payment = $this->transactionRunner->run(function () use ($paymentId, $reason, $rawMessage, $providerReference): Payment {
            $payment = $this->paymentGateway->findForUpdate($paymentId);
            $payment->fail($reason, $rawMessage, $this->clock->now(), $providerReference);

            $this->paymentGateway->save($payment);

            return $payment;
        });

        $this->domainEventDispatcher->dispatch(...$payment->releaseEvents());
    }
}
