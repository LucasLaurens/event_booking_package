<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Payment;

use Exception;
use LucasLaurens\EventBooking\Domain\ValueObjects\RefundCause;
use LucasLaurens\EventBooking\Application\Payments\RefundRequest;
use LucasLaurens\EventBooking\Domain\Entities\{Booking, Payment, Refund};
use LucasLaurens\EventBooking\Application\Ports\{PaymentGateway, PaymentProvider, RefundGateway};
use LucasLaurens\EventBooking\Application\Ports\{Clock, DomainEventDispatcher, IdentityGenerator};

/**
 * Hands money back through the provider: the refund due of a cancelled booking, or a payment the booking
 * no longer needed. The refund is stored in the transaction that decided it, then requested once
 * committed: the refunds table is the outbox (ADR 0005).
 *
 * @internal
 */
final readonly class BookingRefunds
{
    public function __construct(
        private PaymentGateway $paymentGateway,
        private RefundGateway $refundGateway,
        private PaymentProvider $paymentProvider,
        private IdentityGenerator $identityGenerator,
        private Clock $clock,
        private DomainEventDispatcher $domainEventDispatcher,
    ) {
    }

    /**
     * Call it inside the transaction that cancelled the booking, which already locks the booking.
     *
     * @return list<Refund> empty when nothing is due
     */
    public function storeRefundDueOf(Booking $booking): array
    {
        if ($booking->getRefundDue()->isZero()) {
            return [];
        }

        $payment = $this->paymentGateway->findPaidDepositForUpdate($booking->id);
        $refund = $payment->refund(
            $this->identityGenerator->generate(),
            $booking->getRefundDue(),
            RefundCause::BookingCancelled,
            $this->refundGateway->findOfPayment($payment->id),
        );
        $this->refundGateway->add($refund);

        return [$refund];
    }

    /**
     * The whole payment goes back: it succeeded on a booking already paid or cancelled. Call it inside the
     * transaction that confirmed the payment, which already locks it.
     */
    public function storeRefundOfUnneeded(Payment $payment): Refund
    {
        $refund = $payment->refund(
            $this->identityGenerator->generate(),
            $payment->amount,
            RefundCause::PaymentNotNeeded,
            $this->refundGateway->findOfPayment($payment->id),
        );
        $this->refundGateway->add($refund);

        return $refund;
    }

    /**
     * Call it after the commit. Each refund is announced as soon as it was asked for, so a crash mid-loop
     * leaves only the rest to the sweep. O(n) provider calls for n refunds.
     *
     * @param list<Refund> $refunds
     */
    public function requestAndAnnounce(array $refunds): void
    {
        foreach ($refunds as $refund) {
            $this->requestFromProvider($refund);
            $this->domainEventDispatcher->dispatch(...$refund->releaseEvents());
        }
    }

    /**
     * Call it after the commit. A provider error leaves the refund not requested, for the sweep to ask
     * again with the same id; it never undoes what was committed.
     *
     * @return bool whether the provider accepted the request
     */
    public function requestFromProvider(Refund $refund): bool
    {
        try {
            $this->paymentProvider->requestRefund(new RefundRequest(
                refundId: $refund->id,
                paymentReference: $refund->paymentReference,
                amountCents: $refund->amount->cents,
                currency: $refund->currency,
            ));
        } catch (Exception) {
            return false;
        }

        // The provider may have settled the refund before answering: only the outbox flag is written.
        $this->refundGateway->markRequested($refund->id, $this->clock->now());

        return true;
    }
}
