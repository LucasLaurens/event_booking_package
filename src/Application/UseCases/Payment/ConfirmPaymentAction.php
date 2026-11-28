<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Payment;

use Throwable;
use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use LucasLaurens\EventBooking\Domain\Statuses\BookingStatus;
use LucasLaurens\EventBooking\Application\Ports\{BookingGateway, Clock, DomainEventDispatcher};
use LucasLaurens\EventBooking\Application\Ports\{EventGateway, PaymentGateway, TransactionRunner};

/**
 * Called by the host once its provider reports the money arrived. Never expose it to end users:
 * only the host (SystemActor) may declare that money was received.
 */
final readonly class ConfirmPaymentAction implements PaymentMustBeConfirmed
{
    public function __construct(
        private PaymentGateway $paymentGateway,
        private BookingGateway $bookingGateway,
        private EventGateway $eventGateway,
        private TransactionRunner $transactionRunner,
        private Clock $clock,
        private DomainEventDispatcher $domainEventDispatcher,
    ) {
    }

    /** @throws Throwable */
    public function handle(SystemActor $host, string $paymentId, string $providerReference): void
    {
        $bookingId = $this->paymentGateway->find($paymentId)->bookingId;

        $events = $this->transactionRunner->run(function () use ($paymentId, $providerReference, $bookingId): array {
            // Booking before payment: actions taking both lock them in this order, so they never deadlock.
            $booking = $this->bookingGateway->findForUpdate($bookingId);
            $payment = $this->paymentGateway->findForUpdate($paymentId);

            $payment->confirm($providerReference, $this->clock->now());

            $this->paymentGateway->save($payment);

            // Money for a booking that no longer waits for it leaves the booking as it is.
            if (BookingStatus::Pending === $booking->getStatus()) {
                $booking->recordDepositPayment($payment->amount, $this->eventGateway->find($booking->eventId));
                $this->bookingGateway->save($booking);
            }

            return [...$payment->releaseEvents(), ...$booking->releaseEvents()];
        });

        $this->domainEventDispatcher->dispatch(...$events);
    }
}
