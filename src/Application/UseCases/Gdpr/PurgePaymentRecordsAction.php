<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Gdpr;

use Throwable;
use DateTimeImmutable;
use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use LucasLaurens\EventBooking\Application\Ports\{PaymentGateway, RefundGateway, TransactionRunner};

/**
 * End of the legal retention (ADR 0004): deletes every payment, of any user, that settled before the date
 * the host passes, with its refunds, once they all settled before it too. A payment with a pending refund
 * stays. Bookings stay. Announces nothing.
 *
 * Runs in batches, each one transaction deleting refunds then their payments: O(p + r) rows deleted in
 * O(p / BATCH_SIZE) transactions, for p payments and r refunds purged, each batch an indexed lookup.
 */
final readonly class PurgePaymentRecordsAction implements PaymentRecordsMustBePurged
{
    /** Keeps each transaction short and the id list under every database's placeholder limit. */
    public const BATCH_SIZE = 500;

    public function __construct(
        private PaymentGateway $paymentGateway,
        private RefundGateway $refundGateway,
        private TransactionRunner $transactionRunner,
    ) {
    }

    /**
     * @return int how many payments and refunds it deleted
     *
     * @throws Throwable
     */
    public function handle(SystemActor $host, DateTimeImmutable $settledBefore): int
    {
        $deleted = 0;

        do {
            [$batchSize, $batchDeleted] = $this->transactionRunner->run(fn (): array => $this->purgeBatch($settledBefore));
            $deleted += $batchDeleted;
        } while (self::BATCH_SIZE === $batchSize);

        return $deleted;
    }

    /**
     * Locking the payments first keeps a refund from being added to one while it goes.
     *
     * @return array{int, int} the payments found, then the payments and refunds deleted
     */
    private function purgeBatch(DateTimeImmutable $settledBefore): array
    {
        $paymentIds = $this->paymentGateway->findPurgeableIdsForUpdate($settledBefore, self::BATCH_SIZE);
        // Refunds first: their foreign key to the payment is restricted.
        $deleted = $this->refundGateway->deleteOfPayments($paymentIds) + $this->paymentGateway->deleteMany($paymentIds);

        return [count($paymentIds), $deleted];
    }
}
