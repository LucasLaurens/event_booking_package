<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Tests\Fixtures;

use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Grammars\SQLiteGrammar;

/**
 * SQLite has no row locks, so its grammar drops them: this one leaves a comment instead, for a test to
 * see which rows a query meant to lock.
 */
final class LockMarkingSQLiteGrammar extends SQLiteGrammar
{
    public const MARK = '/* locked */';

    /**
     * @param bool|string $value
     */
    protected function compileLock(Builder $query, $value): string
    {
        return self::MARK;
    }
}
