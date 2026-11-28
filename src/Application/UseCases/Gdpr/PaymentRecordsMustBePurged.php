<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Gdpr;

use DateTimeImmutable;
use LucasLaurens\EventBooking\Domain\Actors\SystemActor;

interface PaymentRecordsMustBePurged
{
    public function handle(SystemActor $host, DateTimeImmutable $settledBefore): int;
}
