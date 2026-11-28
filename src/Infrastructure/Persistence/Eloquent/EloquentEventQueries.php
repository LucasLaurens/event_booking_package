<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent;

use LucasLaurens\EventBooking\Domain\Statuses\RefundStatus;
use LucasLaurens\EventBooking\Application\UseCases\Event\EventResponse;
use LucasLaurens\EventBooking\Application\Queries\{EventPage, EventQueries, EventRefunds, RefundTally};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{EventRecord, PaymentRecord, RefundRecord};

final readonly class EloquentEventQueries implements EventQueries
{
    public function __construct(
        private ConfiguredModels $models,
        private EventMapper $mapper,
    ) {
    }

    public function paginatePublished(int $page, int $perPage): EventPage
    {
        $paginator = $this->models->queryEvents()
            ->wherePublished()
            ->orderBy('scheduled_at')
            ->paginate(perPage: $perPage, page: $page);

        return new EventPage(
            events: array_values(array_map(
                $this->mapper->toResponse(...),
                $paginator->items(),
            )),
            page: $page,
            perPage: $perPage,
            total: $paginator->total(),
        );
    }

    public function listOwnedBy(int $ownerId): array
    {
        return array_values($this->models->queryEvents()
            ->whereOwnedBy($ownerId)
            ->orderBy('scheduled_at')
            ->get()
            ->map(fn (EventRecord $record): EventResponse => $this->mapper->toResponse($record))
            ->all());
    }

    /**
     * One grouped query over the refunds of the event's payments: O(r) in those refunds, reached through
     * the indexes on bookings.event_id and payments.booking_id.
     */
    public function summarizeRefundsOf(int $eventId): EventRefunds
    {
        $bookings = $this->models->queryBookings();
        $payments = PaymentRecord::query();
        $tallies = RefundRecord::query()
            ->whereIn('payment_id', $payments
                ->select($payments->qualifyColumn('id'))
                ->whereIn('booking_id', $bookings->select($bookings->qualifyColumn('id'))->where('event_id', $eventId)))
            ->groupBy('state')
            ->selectRaw('state, count(*) as refund_count, sum(amount) as amount_cents')
            ->withCasts(['refund_count' => 'integer', 'amount_cents' => 'integer'])
            ->get()
            ->mapWithKeys(fn (RefundRecord $tally): array => [
                $tally->state->value => new RefundTally($tally->refund_count, $tally->amount_cents),
            ]);
        $tallyOf = fn (RefundStatus $status): RefundTally => $tallies->get($status->value, new RefundTally(0, 0));

        return new EventRefunds(
            pending: $tallyOf(RefundStatus::Pending),
            succeeded: $tallyOf(RefundStatus::Succeeded),
            failed: $tallyOf(RefundStatus::Failed),
        );
    }
}
