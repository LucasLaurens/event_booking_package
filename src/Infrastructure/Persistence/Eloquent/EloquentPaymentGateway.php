<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Builder;
use LucasLaurens\EventBooking\Domain\Entities\Payment;
use LucasLaurens\EventBooking\Application\Ports\PaymentGateway;
use LucasLaurens\EventBooking\Domain\Exceptions\PaymentNotFound;
use LucasLaurens\EventBooking\Domain\Statuses\{BookingStatus, PaymentStatus};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\PaymentRecord;

final readonly class EloquentPaymentGateway implements PaymentGateway
{
    public function __construct(
        private ConfiguredModels $models,
        private PaymentMapper $mapper,
    ) {
    }

    public function add(Payment $payment): void
    {
        (new PaymentRecord())->forceFill($this->mapper->toNewAttributes($payment))->save();
    }

    public function find(string $paymentId): Payment
    {
        return $this->mapper->toEntity($this->queryWithEventId()->find($paymentId) ?? throw PaymentNotFound::withId($paymentId));
    }

    public function findForUpdate(string $paymentId): Payment
    {
        return $this->mapper->toEntity($this->queryWithEventId()->lockForUpdate()->find($paymentId) ?? throw PaymentNotFound::withId($paymentId));
    }

    public function findPaidDepositForUpdate(int $bookingId): Payment
    {
        $record = $this->queryWithEventId()
            ->where('booking_id', $bookingId)
            ->where('state', PaymentStatus::Succeeded)
            ->orderBy('settled_at')
            ->orderBy('id')
            ->lockForUpdate()
            ->first();

        return $this->mapper->toEntity($record ?? throw PaymentNotFound::paidDepositOfBooking($bookingId));
    }

    public function findPendingPaymentIdsNoLongerAwaited(): array
    {
        $bookings = $this->models->queryBookings();

        return array_values(PaymentRecord::query()
            ->where('state', PaymentStatus::Pending)
            ->whereIn('booking_id', $bookings->select($bookings->qualifyColumn('id'))->where('state', '!=', BookingStatus::Pending))
            ->orderBy('id')
            ->get(['id'])
            ->map(fn (PaymentRecord $record): string => $record->id)
            ->all());
    }

    public function save(Payment $payment): void
    {
        PaymentRecord::query()->whereKey($payment->id)->update($this->mapper->toChangedAttributes($payment));
    }

    /**
     * The event id lives on the booking. Read through a subquery rather than a join, so a lock
     * taken on the payment never extends to its booking.
     *
     * @return Builder<PaymentRecord>
     */
    private function queryWithEventId(): Builder
    {
        $bookings = $this->models->queryBookings();

        return PaymentRecord::query()->select('*')->addSelect(['event_id' => $bookings
            ->select('event_id')
            ->whereColumn($bookings->qualifyColumn('id'), (new PaymentRecord())->qualifyColumn('booking_id')),
        ]);
    }
}
