<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event;

use Throwable;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Event\EventRepositoryInterface;

readonly class CancelAction implements EventMustBeCancellable
{
    public function __construct(
        private EventRepositoryInterface $eventRepository
    ) {
    }

    /** @throws Throwable */
    public function handle(EventCancellingInput $input): void
    {
        $this->eventRepository->cancel($input);
    }
}
