<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent;

use DateTimeImmutable;
use Illuminate\Database\Eloquent\Builder;
use LucasLaurens\EventBooking\Domain\Entities\Refund;
use LucasLaurens\EventBooking\Domain\Statuses\RefundStatus;
use LucasLaurens\EventBooking\Application\Ports\RefundGateway;
use LucasLaurens\EventBooking\Domain\Exceptions\RefundNotFound;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{PaymentRecord, RefundRecord};

final readonly class EloquentRefundGateway implements RefundGateway
{
    public function __construct(
        private ConfiguredModels $models,
        private RefundMapper $mapper,
    ) {
    }

    public function add(Refund $refund): void
    {
        (new RefundRecord())->forceFill($this->mapper->toNewAttributes($refund))->save();
    }

    public function find(string $refundId): Refund
    {
        return $this->mapper->toEntity($this->queryWithPaymentDetails()->find($refundId) ?? throw RefundNotFound::withId($refundId));
    }

    public function findForUpdate(string $refundId): Refund
    {
        return $this->mapper->toEntity($this->queryWithPaymentDetails()->lockForUpdate()->find($refundId) ?? throw RefundNotFound::withId($refundId));
    }

    public function findOfPayment(string $paymentId): array
    {
        return array_values($this->queryWithPaymentDetails()
            ->where('payment_id', $paymentId)
            ->get()
            ->map(fn (RefundRecord $record): Refund => $this->mapper->toEntity($record))
            ->all());
    }

    public function findUnsent(int $limit): array
    {
        return array_values($this->queryWithPaymentDetails()
            ->where('state', RefundStatus::Pending)
            ->whereNull('requested_at')
            ->orderBy('id')
            ->limit($limit)
            ->get()
            ->map(fn (RefundRecord $record): Refund => $this->mapper->toEntity($record))
            ->all());
    }

    public function markRequested(string $refundId, DateTimeImmutable $requestedAt): void
    {
        RefundRecord::query()
            ->whereKey($refundId)
            ->where('state', RefundStatus::Pending)
            ->whereNull('requested_at')
            ->update(['requested_at' => $requestedAt]);
    }

    public function findOfUser(int $userId): array
    {
        return array_values($this->queryWithPaymentDetails()
            ->whereIn('payment_id', $this->queryPaymentIdsOfUser($userId))
            ->get()
            ->map(fn (RefundRecord $record): Refund => $this->mapper->toEntity($record))
            ->all());
    }

    public function emptyRawMessagesOfUser(int $userId): void
    {
        RefundRecord::query()->whereIn('payment_id', $this->queryPaymentIdsOfUser($userId))->update(['raw_message' => '']);
    }

    public function deleteOfPayments(array $paymentIds): int
    {
        return RefundRecord::query()->whereIn('payment_id', $paymentIds)->toBase()->delete();
    }

    public function save(Refund $refund): void
    {
        RefundRecord::query()->whereKey($refund->id)->update($this->mapper->toChangedAttributes($refund));
    }

    /**
     * @return Builder<PaymentRecord>
     */
    private function queryPaymentIdsOfUser(int $userId): Builder
    {
        return PaymentRecord::query()->select('id')->whereIn('booking_id', $this->models->queryBookingIdsOf($userId));
    }

    /**
     * The payment reference and booking id live on the payment, the event id on the booking. Read
     * through subqueries rather than joins, so a lock taken on a refund never extends to them.
     *
     * @return Builder<RefundRecord>
     */
    private function queryWithPaymentDetails(): Builder
    {
        $paymentId = (new RefundRecord())->qualifyColumn('payment_id');
        $payments = fn (): Builder => PaymentRecord::query()->whereColumn((new PaymentRecord())->qualifyColumn('id'), $paymentId);
        $bookings = $this->models->queryBookings();

        return RefundRecord::query()->select('*')->addSelect([
            'payment_reference' => $payments()->select('provider_reference'),
            'booking_id' => $payments()->select('booking_id'),
            'event_id' => $bookings
                ->select('event_id')
                ->whereIn($bookings->qualifyColumn('id'), $payments()->select('booking_id')),
        ]);
    }
}
