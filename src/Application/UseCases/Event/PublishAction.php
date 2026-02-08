<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Event;

use Throwable;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Event\EventRepositoryInterface;

readonly class PublishAction implements EventMustBePublishable
{
    public function __construct(
        private EventRepositoryInterface $eventRepository
    ) {
    }

    /** @throws Throwable */
    public function handle(EventPublishingInput $input): void
    {
        $this->eventRepository->publish($input);
    }
}
