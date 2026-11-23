<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\Gateways;

use Throwable;
use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Application\UseCases\Event\Store\EventStoringInput;
use LucasLaurens\EventBooking\Application\UseCases\Event\Update\EventUpdatingInput;

/**
 * @internal
 */
interface EventGateway
{
    /** @throws Throwable */
    public function store(EventStoringInput $input): Event;

    /** @throws Throwable */
    public function update(EventUpdatingInput $input): Event;

    /** @throws Throwable */
    public function close(int $eventId): void;

    /** @throws Throwable */
    public function publish(int $eventId): void;
}
