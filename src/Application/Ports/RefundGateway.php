<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\Ports;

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

    public function save(Refund $refund): void;
}
