<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event;

use Throwable;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Event\EventRepositoryInterface;

readonly class DeleteAction implements EventMustBeDeletable
{
    public function __construct(
        private EventRepositoryInterface $eventRepository
    ) {
    }

    /** @throws Throwable */
    public function handle(EventDeletingInput $input): void
    {
        $this->eventRepository->delete($input);
    }
}
