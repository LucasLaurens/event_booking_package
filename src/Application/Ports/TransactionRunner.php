<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Application\Ports;

use Closure;
use Throwable;

/**
 * Runs a unit of work atomically: every write inside it is kept, or none is.
 *
 * @internal
 */
interface TransactionRunner
{
    /**
     * @template TResult
     *
     * @param Closure(): TResult $work
     *
     * @return TResult
     *
     * @throws Throwable
     */
    public function run(Closure $work): mixed;
}
