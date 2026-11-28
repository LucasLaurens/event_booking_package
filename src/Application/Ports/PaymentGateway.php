<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\Ports;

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

    public function save(Payment $payment): void;
}
