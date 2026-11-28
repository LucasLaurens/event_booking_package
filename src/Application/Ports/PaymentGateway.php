<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\Ports;

use DateTimeImmutable;
use LucasLaurens\EventBooking\Domain\Entities\Payment;
use LucasLaurens\EventBooking\Domain\Exceptions\PaymentNotFound;

/**
 * @internal
 */
interface PaymentGateway
{
    public function add(Payment $payment): void;

    /**
     * @throws PaymentNotFound
     */
    public function find(string $paymentId): Payment;

    /**
     * Loads the payment and keeps it locked until the surrounding transaction ends.
     *
     * @throws PaymentNotFound
     */
    public function findForUpdate(string $paymentId): Payment;

    /**
     * The first succeeded payment of the booking, the one that activated it, locked until the
     * surrounding transaction ends.
     *
     * @throws PaymentNotFound
     */
    public function findPaidDepositForUpdate(int $bookingId): Payment;

    /**
     * Ids of the pending payments whose booking is no longer pending, which never becomes pending again.
     *
     * @return list<string>
     */
    public function findPendingPaymentIdsNoLongerAwaited(): array;

    /**
     * Every payment of the bookings the user made, whatever its status.
     *
     * @return list<Payment>
     */
    public function findOfUser(int $userId): array;

    /**
     * Empties the provider's raw message on the payments of the user's bookings and keeps the failure
     * reason (ADR 0004). Call it before the bookings are unlinked from the user.
     */
    public function emptyRawMessagesOfUser(int $userId): void;

    /**
     * Up to `$limit` ids of payments settled before the date whose refunds all settled before it too,
     * and whose booking is done or cancelled, locked until the surrounding transaction ends.
     *
     * @return list<string>
     */
    public function findPurgeableIdsForUpdate(DateTimeImmutable $settledBefore, int $limit): array;

    /**
     * Deletes the payments, whose refunds must already be gone, and returns how many it deleted.
     *
     * @param list<string> $paymentIds
     */
    public function deleteMany(array $paymentIds): int;

    public function save(Payment $payment): void;
}
