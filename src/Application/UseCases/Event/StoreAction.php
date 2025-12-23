<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event;

use Throwable;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Event\EventRepositoryInterface;

final readonly class StoreAction implements EventMustBeStorable
{
    public function __construct(
        private EventRepositoryInterface $eventRepository
    ) {
    }

    /** @throws Throwable */
    public function handle(EventStoringInput $input): void
    {
        $this->eventRepository->store($input);
    }
}
