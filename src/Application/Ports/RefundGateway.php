<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\Ports;

use DateTimeImmutable;
use LucasLaurens\EventBooking\Domain\Entities\Refund;
use LucasLaurens\EventBooking\Domain\Exceptions\RefundNotFound;

/**
 * @internal
 */
interface RefundGateway
{
    public function add(Refund $refund): void;

    /**
     * @throws RefundNotFound
     */
    public function find(string $refundId): Refund;

    /**
     * Loads the refund and keeps it locked until the surrounding transaction ends.
     *
     * @throws RefundNotFound
     */
    public function findForUpdate(string $refundId): Refund;

    /**
     * Every refund of the payment, whatever its status. Lock the payment first so no other refund
     * of it is stored meanwhile.
     *
     * @return list<Refund>
     */
    public function findOfPayment(string $paymentId): array;

    /**
     * Up to `$limit` pending refunds the provider has not accepted yet, its call failed or never came,
     * oldest first.
     *
     * @return list<Refund>
     */
    public function findUnsent(int $limit): array;

    /**
     * Records that the provider accepted the refund, only while it is pending and not yet marked: an
     * outcome the provider reported before it answered stays as it is.
     */
    public function markRequested(string $refundId, DateTimeImmutable $requestedAt): void;

    /**
     * Every refund of the payments of the bookings the user made, whatever its status.
     *
     * @return list<Refund>
     */
    public function findOfUser(int $userId): array;

    /**
     * Empties the provider's raw message on the refunds of the user's bookings and keeps the failure
     * reason (ADR 0004). Call it before the bookings are unlinked from the user.
     */
    public function emptyRawMessagesOfUser(int $userId): void;

    /**
     * Deletes every refund of the payments and returns how many it deleted.
     *
     * @param list<string> $paymentIds
     */
    public function deleteOfPayments(array $paymentIds): int;

    public function save(Refund $refund): void;
}
