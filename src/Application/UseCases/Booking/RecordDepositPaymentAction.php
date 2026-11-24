<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Booking;

use Throwable;
use LucasLaurens\EventBooking\Domain\Entities\Booking;
use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use LucasLaurens\EventBooking\Domain\ValueObjects\Money;
use LucasLaurens\EventBooking\Domain\Events\BookingActivated;
use LucasLaurens\EventBooking\Application\Ports\{BookingGateway, EventGateway};
use LucasLaurens\EventBooking\Application\Ports\{DomainEventDispatcher, TransactionRunner};

/**
 * Called by the host once its payment gateway confirmed the deposit. Never expose it to end users:
 * only the host (SystemActor) may declare that money was received.
 */
final readonly class RecordDepositPaymentAction implements DepositPaymentMustBeRecordable
{
    public function __construct(
        private BookingGateway $bookingGateway,
        private EventGateway $eventGateway,
        private TransactionRunner $transactionRunner,
        private DomainEventDispatcher $domainEventDispatcher,
    ) {
    }

    /** @throws Throwable */
    public function handle(SystemActor $host, int $bookingId, int $amountInCents): BookingResponse
    {
        $booking = BookingResponse::fromEntity($this->transactionRunner->run(function () use ($bookingId, $amountInCents): Booking {
            $booking = $this->bookingGateway->findForUpdate($bookingId);
            $booking->recordDepositPayment(Money::ofCents($amountInCents), $this->eventGateway->find($booking->eventId));

            $this->bookingGateway->save($booking);

            return $booking;
        }));

        $this->domainEventDispatcher->dispatch(new BookingActivated($booking->id, $booking->eventId));

        return $booking;
    }
}
