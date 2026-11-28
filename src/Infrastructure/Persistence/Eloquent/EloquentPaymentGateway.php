<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent;

use LucasLaurens\EventBooking\Domain\Entities\Payment;
use LucasLaurens\EventBooking\Application\Ports\PaymentGateway;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\PaymentRecord;

final readonly class EloquentPaymentGateway implements PaymentGateway
{
    public function __construct(
        private PaymentMapper $mapper,
    ) {
    }

    public function add(Payment $payment): void
    {
        (new PaymentRecord())->forceFill($this->mapper->toNewAttributes($payment))->save();
    }

    public function save(Payment $payment): void
    {
        PaymentRecord::query()->whereKey($payment->id)->update($this->mapper->toChangedAttributes($payment));
    }
}
