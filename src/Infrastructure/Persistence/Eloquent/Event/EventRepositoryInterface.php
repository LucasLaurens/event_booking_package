<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Event;

use Throwable;
use LucasLaurens\EventBooking\Application\UseCases\Event\{EventStateInput
};
use LucasLaurens\EventBooking\Application\UseCases\Event\Store\EventStoringInput;
use LucasLaurens\EventBooking\Application\UseCases\Event\Update\EventUpdatingInput;

interface EventRepositoryInterface
{
    /** @throws Throwable */
    public function store(EventStoringInput $input): void;

    /** @throws Throwable */
    public function update(EventUpdatingInput $input): void;

    /** @throws Throwable */
    public function cancel(EventStateInput $input): void;

    /** @throws Throwable */
    public function publish(EventStateInput $input): void;
}
