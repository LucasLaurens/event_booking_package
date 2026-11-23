<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Gdpr;

use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use LucasLaurens\EventBooking\Application\UseCases\Event\EventResponse;
use LucasLaurens\EventBooking\Application\UseCases\Booking\BookingResponse;
use LucasLaurens\EventBooking\Application\Gateways\{BookingGateway, EventGateway};

final readonly class ExportUserDataAction implements UserDataMustBeExported
{
    public function __construct(
        private BookingGateway $bookingGateway,
        private EventGateway $eventGateway,
    ) {
    }

    public function handle(SystemActor $host, int $userId): UserDataExport
    {
        return new UserDataExport(
            bookings: array_map(
                BookingResponse::fromEntity(...),
                $this->bookingGateway->findBookingsOfUser($userId),
            ),
            ownedEvents: array_map(
                EventResponse::fromEntity(...),
                $this->eventGateway->findEventsOwnedBy($userId),
            ),
        );
    }
}
