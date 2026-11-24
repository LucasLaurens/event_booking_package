<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event;

use LucasLaurens\EventBooking\Domain\Actors\SystemActor;

interface DueEventsMustFinish
{
    /**
     * @return int how many events were finished
     */
    public function handle(SystemActor $system): int;
}
