<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event;

use Throwable;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Event\EventRepositoryInterface;

final readonly class UpdateAction implements EventMustBeUpdatable
{
    public function __construct(
        private EventRepositoryInterface $eventRepository
    ) {
    }

    /** @throws Throwable */
    public function handle(EventUpdatingInput $input): void
    {
        $this->eventRepository->update($input);
    }
}
