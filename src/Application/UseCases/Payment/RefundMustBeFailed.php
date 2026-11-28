<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Payment;

use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use LucasLaurens\EventBooking\Domain\ValueObjects\RefundFailureReason;

interface RefundMustBeFailed
{
    public function handle(SystemActor $host, string $refundId, RefundFailureReason $reason, string $rawMessage, ?string $providerReference = null): void;
}
