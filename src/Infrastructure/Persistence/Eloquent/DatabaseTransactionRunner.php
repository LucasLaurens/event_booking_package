<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent;

use Closure;
use Illuminate\Database\ConnectionInterface;
use LucasLaurens\EventBooking\Application\Ports\TransactionRunner;

final readonly class DatabaseTransactionRunner implements TransactionRunner
{
    public function __construct(
        private ConnectionInterface $connection,
    ) {
    }

    public function run(Closure $work): mixed
    {
        return $this->connection->transaction($work);
    }
}
