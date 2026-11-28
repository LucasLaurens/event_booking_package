<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Payment;

use Throwable;
use LucasLaurens\EventBooking\Domain\Entities\Refund;
use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use LucasLaurens\EventBooking\Domain\ValueObjects\RefundFailureReason;
use LucasLaurens\EventBooking\Application\Ports\{Clock, DomainEventDispatcher, RefundGateway, TransactionRunner};

/**
 * Called by the host once its provider reports a refund gave nothing back.
 */
final readonly class FailRefundAction implements RefundMustBeFailed
{
    public function __construct(
        private RefundGateway $refundGateway,
        private TransactionRunner $transactionRunner,
        private Clock $clock,
        private DomainEventDispatcher $domainEventDispatcher,
    ) {
    }

    /** @throws Throwable */
    public function handle(SystemActor $host, string $refundId, RefundFailureReason $reason, string $rawMessage, ?string $providerReference = null): void
    {
        $refund = $this->transactionRunner->run(function () use ($refundId, $reason, $rawMessage, $providerReference): Refund {
            $refund = $this->refundGateway->findForUpdate($refundId);
            $refund->fail($reason, $rawMessage, $this->clock->now(), $providerReference);

            $this->refundGateway->save($refund);

            return $refund;
        });

        $this->domainEventDispatcher->dispatch(...$refund->releaseEvents());
    }
}
