<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\UseCases\Payment;

use Throwable;
use LucasLaurens\EventBooking\Domain\ValueObjects\RefundCause;
use LucasLaurens\EventBooking\Domain\Entities\{Booking, Refund};
use LucasLaurens\EventBooking\Application\Payments\RefundRequest;
use LucasLaurens\EventBooking\Application\Ports\{Clock, IdentityGenerator, PaymentGateway, PaymentProvider, RefundGateway};

/**
 * Hands the refund due of a cancelled booking back through the provider. The refund is stored with the
 * cancellation, then requested once committed: the refunds table is the outbox (ADR 0005).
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
