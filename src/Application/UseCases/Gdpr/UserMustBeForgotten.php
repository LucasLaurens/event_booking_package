<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Gdpr;

use LucasLaurens\EventBooking\Domain\Actors\SystemActor;

interface UserMustBeForgotten
{
    public function handle(SystemActor $host, int $userId): void;
}
