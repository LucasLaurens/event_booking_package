<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Payment;

use Throwable;
use LucasLaurens\EventBooking\Domain\Entities\Refund;
use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use LucasLaurens\EventBooking\Application\Ports\{Clock, DomainEventDispatcher, RefundGateway, TransactionRunner};

/**
 * Called by the host once its provider reports the money went back to the participant.
 */
final readonly class ConfirmRefundAction implements RefundMustBeConfirmed
{
    public function __construct(
        private RefundGateway $refundGateway,
        private TransactionRunner $transactionRunner,
        private Clock $clock,
        private DomainEventDispatcher $domainEventDispatcher,
    ) {
    }

    /** @throws Throwable */
    public function handle(SystemActor $host, string $refundId, string $providerReference): void
    {
        $refund = $this->transactionRunner->run(function () use ($refundId, $providerReference): Refund {
            $refund = $this->refundGateway->findForUpdate($refundId);
            $refund->confirm($providerReference, $this->clock->now());

            $this->refundGateway->save($refund);

            return $refund;
        });

        $this->domainEventDispatcher->dispatch(...$refund->releaseEvents());
    }
}
