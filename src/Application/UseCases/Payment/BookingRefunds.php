<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Payment;

use Throwable;
use LucasLaurens\EventBooking\Domain\ValueObjects\RefundCause;
use LucasLaurens\EventBooking\Application\Payments\RefundRequest;
use LucasLaurens\EventBooking\Domain\Entities\{Booking, Payment, Refund};
use LucasLaurens\EventBooking\Application\Ports\{Clock, IdentityGenerator, PaymentGateway, PaymentProvider, RefundGateway};

/**
 * Hands money back through the provider: the refund due of a cancelled booking, or a payment the booking
 * no longer needed. The refund is stored in the transaction that decided it, then requested once
 * committed: the refunds table is the outbox (ADR 0005).
 */
final readonly class BookingRefunds
{
    public function __construct(
        private PaymentGateway $paymentGateway,
        private RefundGateway $refundGateway,
        private PaymentProvider $paymentProvider,
        private IdentityGenerator $identityGenerator,
        private Clock $clock,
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
     * Call it after the commit. A provider error leaves the refund not requested, for the sweep to ask
     * again with the same id; it never undoes what was committed.
     */
    public function requestFromProvider(Refund $refund): void
    {
        try {
            $this->paymentProvider->requestRefund(new RefundRequest(
                refundId: $refund->id,
                paymentReference: $refund->paymentReference,
                amountCents: $refund->amount->cents,
                currency: $refund->currency,
            ));
        } catch (Throwable) {
            return;
        }

        $refund->markRequested($this->clock->now());
        $this->refundGateway->save($refund);
    }
}
