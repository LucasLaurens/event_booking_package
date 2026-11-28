<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Gdpr;

use Throwable;
use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Domain\Statuses\EventStatus;
use LucasLaurens\EventBooking\Domain\Actors\{SystemActor, UserActor};
use LucasLaurens\EventBooking\Application\Ports\{Clock, TransactionRunner};
use LucasLaurens\EventBooking\Application\UseCases\Event\EventMustBeClosable;
use LucasLaurens\EventBooking\Application\UseCases\Booking\BookingMustBeCancellable;
use LucasLaurens\EventBooking\Application\Ports\{BookingGateway, EventGateway, PaymentGateway, RefundGateway};

/**
 * GDPR erasure. Call it before deleting the user in the host: their open bookings are cancelled as if they
 * cancelled them, their upcoming events closed, their drafts deleted, every remaining record is
 * unlinked from them (ADR 0003) and the provider's raw message emptied on their payments and refunds,
 * which are kept for the legal retention (ADR 0004). Each step is atomic and skips what is already done, so a failed run can
 * simply be run again.
 */
final readonly class ForgetUserAction implements UserMustBeForgotten
{
    public function __construct(
        private BookingGateway $bookingGateway,
        private EventGateway $eventGateway,
        private PaymentGateway $paymentGateway,
        private RefundGateway $refundGateway,
        private BookingMustBeCancellable $cancelBooking,
        private EventMustBeClosable $closeEvent,
        private TransactionRunner $transactionRunner,
        private Clock $clock,
    ) {
    }

    /** @throws Throwable */
    public function handle(SystemActor $host, int $userId): void
    {
        $leavingUser = UserActor::ofUser($userId);

        foreach ($this->bookingGateway->findOpenBookingIdsOfUser($userId) as $bookingId) {
            $this->cancelBooking->handle($leavingUser, $bookingId);
        }

        foreach ($this->eventGateway->findEventsOwnedBy($userId) as $event) {
            $this->retireOwnedEvent($leavingUser, $event);
        }

        $this->transactionRunner->run(function () use ($userId): void {
            // Payments reach the user through the booking, so they go before the booking is unlinked.
            $this->paymentGateway->emptyRawMessagesOfUser($userId);
            $this->refundGateway->emptyRawMessagesOfUser($userId);
            $this->bookingGateway->unlinkBookingsOf($userId);
            $this->eventGateway->unlinkEventsOwnedBy($userId);
        });
    }

    /**
     * A draft never reached anyone, so it goes; an upcoming event is closed so its participants are refunded.
     */
    private function retireOwnedEvent(UserActor $leavingUser, Event $event): void
    {
        if (EventStatus::Draft === $event->getStatus()) {
            $this->eventGateway->delete($event->id);

            return;
        }

        if (EventStatus::Published === $event->getStatus() && ! $event->isDayOver($this->clock->now())) {
            $this->closeEvent->handle($leavingUser, $event->id);
        }
    }
}
