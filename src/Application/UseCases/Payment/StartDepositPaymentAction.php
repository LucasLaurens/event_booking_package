<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Payment;

use Throwable;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Domain\Entities\Payment;
use LucasLaurens\EventBooking\Domain\ValueObjects\PaymentFailureReason;
use LucasLaurens\EventBooking\Domain\Exceptions\PaymentProviderUnavailable;
use LucasLaurens\EventBooking\Application\Ports\{Clock, DomainEventDispatcher};
use LucasLaurens\EventBooking\Application\Payments\{PaymentHandle, PaymentRequest};
use LucasLaurens\EventBooking\Application\Ports\{BookingGateway, EventGateway, HostSettings};
use LucasLaurens\EventBooking\Application\Ports\{IdentityGenerator, PaymentGateway, PaymentProvider, TransactionRunner};

final readonly class StartDepositPaymentAction implements DepositPaymentMustBeStartable
{
    public function __construct(
        private BookingGateway $bookingGateway,
        private EventGateway $eventGateway,
        private PaymentGateway $paymentGateway,
        private PaymentProvider $paymentProvider,
        private IdentityGenerator $identityGenerator,
        private HostSettings $hostSettings,
        private TransactionRunner $transactionRunner,
        private Clock $clock,
        private DomainEventDispatcher $domainEventDispatcher,
    ) {
    }

    /** @throws Throwable */
    public function handle(UserActor $participant, int $bookingId): StartedPaymentResponse
    {
        // Committed before the provider is called: the provider never hears of a payment we could lose.
        $payment = $this->transactionRunner->run(function () use ($participant, $bookingId): Payment {
            $booking = $this->bookingGateway->findForUpdate($bookingId);
            $payment = Payment::forDeposit(
                id: $this->identityGenerator->generate(),
                booking: $booking,
                event: $this->eventGateway->find($booking->eventId),
                by: $participant,
                now: $this->clock->now(),
                currency: $this->hostSettings->resolveCurrency(),
                provider: $this->paymentProvider->name(),
            );

            $this->paymentGateway->add($payment);

            return $payment;
        });

        $handle = $this->askProvider($payment);
        $payment->acknowledgeStart();
        $this->domainEventDispatcher->dispatch(...$payment->releaseEvents());

        return new StartedPaymentResponse($payment->id, $handle);
    }

    /**
     * Any provider error fails the payment: the participant starts a new one, nothing is replayed.
     *
     * @throws PaymentProviderUnavailable
     */
    private function askProvider(Payment $payment): PaymentHandle
    {
        try {
            return $this->paymentProvider->startPayment(new PaymentRequest(
                paymentId: $payment->id,
                amountCents: $payment->amount->cents,
                currency: $payment->currency,
                bookingId: $payment->bookingId,
                eventId: $payment->eventId,
            ));
        } catch (Throwable $throwable) {
            // Reloaded under lock: a success the provider reported meanwhile stays, fail() ignores it.
            $failed = $this->transactionRunner->run(function () use ($payment, $throwable): Payment {
                $failed = $this->paymentGateway->findForUpdate($payment->id);
                $failed->fail(PaymentFailureReason::ProviderError, $throwable->getMessage(), $this->clock->now());

                $this->paymentGateway->save($failed);

                return $failed;
            });
            $this->domainEventDispatcher->dispatch(...$failed->releaseEvents());

            throw PaymentProviderUnavailable::forPayment($payment->id, $throwable);
        }
    }
}
