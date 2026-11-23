<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\Gateways;

use DateTimeImmutable;
use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Domain\ValueObjects\EventRevision;

/**
 * @internal
 */
interface EventGateway
{
    public function create(EventRevision $revision, int $ownerId): Event;

    public function find(int $eventId): Event;

    /**
     * Loads the event and keeps it locked until the surrounding transaction ends.
     */
    public function findForUpdate(int $eventId): Event;

    /**
     * Published events scheduled before the given moment, oldest first.
     *
     * @return list<int>
     */
    public function findPublishedEventIdsScheduledBefore(DateTimeImmutable $moment): array;

    public function save(Event $event): void;
}
