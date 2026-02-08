<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Event;

use Throwable;
use LucasLaurens\EventBooking\Application\UseCases\Event\{EventCancellingInput,
    EventPublishingInput,
    EventStoringInput,
    EventUpdatingInput};

interface EventRepositoryInterface
{
    /** @throws Throwable */
    public function store(EventStoringInput $input): void;

    /** @throws Throwable */
    public function update(EventUpdatingInput $input): void;

    /** @throws Throwable */
    public function cancel(EventCancellingInput $input): void;

    /** @throws Throwable */
    public function publish(EventPublishingInput $input): void;
}
