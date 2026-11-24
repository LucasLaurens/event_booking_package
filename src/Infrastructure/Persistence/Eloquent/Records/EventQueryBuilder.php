<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records;

use Illuminate\Database\Eloquent\Builder;
use LucasLaurens\EventBooking\Domain\States\EventStatus;

/**
 * @extends Builder<EventRecord>
 */
final class EventQueryBuilder extends Builder
{
    public function wherePublished(): self
    {
        return $this->where('state', EventStatus::Published->value);
    }

    public function whereOwnedBy(int $ownerId): self
    {
        return $this->where('owner_id', $ownerId);
    }
}
