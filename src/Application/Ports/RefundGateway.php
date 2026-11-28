<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\Ports;

use LucasLaurens\EventBooking\Domain\Entities\Refund;

/**
 * @internal
 */
interface RefundGateway
{
    public function add(Refund $refund): void;

    /**
     * Every refund of the payment, whatever its status. Lock the payment first so no other refund
     * of it is stored meanwhile.
     *
     * @return list<Refund>
     */
    public function findOfPayment(string $paymentId): array;

    public function save(Refund $refund): void;
}
