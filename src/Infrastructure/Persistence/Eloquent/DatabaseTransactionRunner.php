<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent;

use Closure;
use Illuminate\Database\ConnectionInterface;
use LucasLaurens\EventBooking\Application\Ports\TransactionRunner;

/**
 * A unit of work the database picked as a deadlock victim runs again, up to ATTEMPTS times in all: each
 * one loads, under lock, every row it changes, so running it again starts from fresh rows.
 */
final readonly class DatabaseTransactionRunner implements TransactionRunner
{
    private const ATTEMPTS = 3;

    public function __construct(
        private ConnectionInterface $connection,
    ) {
    }

    public function run(Closure $work): mixed
    {
        return $this->connection->transaction($work, self::ATTEMPTS);
    }
}
