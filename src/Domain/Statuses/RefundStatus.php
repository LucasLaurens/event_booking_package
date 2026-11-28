<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Statuses;

enum RefundStatus: string
{
    use HasTransitionTable;

    case Pending = 'pending';
    case Succeeded = 'succeeded';
    case Failed = 'failed';

    /**
     * Both outcomes are final: retrying a failed refund creates a new one, so every attempt stays in the history.
     *
     * @return list<self>
     */
    private function listAllowedTargets(): array
    {
        return match ($this) {
            self::Pending => [self::Succeeded, self::Failed],
            self::Succeeded, self::Failed => [],
        };
    }
}
