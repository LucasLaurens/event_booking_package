<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\Queries;

use LucasLaurens\EventBooking\Application\UseCases\Event\EventResponse;

/**
 * How a host reads events: the same responses the actions return, never the storage records.
 */
interface EventQueries
{
    /**
     * Published events, soonest first.
     */
    public function paginatePublished(int $page, int $perPage): EventPage;

    /**
     * @return list<EventResponse>
     */
    public function listOwnedBy(int $ownerId): array;

    /**
     * The count and amount of the pending, succeeded and failed refunds of one event, to follow a closing.
     */
    public function summarizeRefundsOf(int $eventId): EventRefunds;
}
