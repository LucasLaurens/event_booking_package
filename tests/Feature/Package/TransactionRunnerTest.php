<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Tests\Fixtures\User;
use Illuminate\Support\Facades\DB;
use LucasLaurens\EventBooking\Application\Ports\TransactionRunner;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\DatabaseTransactionRunner;

describe('Transaction runner', function (): void {
    it('rolls back every write of a unit of work that fails', function (): void {
        // Arrange
        $runner = app(TransactionRunner::class);
        $email = fake()->safeEmail();

        // Act
        try {
            $runner->run(function () use ($email): void {
                User::factory()->create(['email' => $email]);

                throw new RuntimeException('The unit of work failed.');
            });
        } catch (RuntimeException) {
        }

        // Assert
        expect(User::query()->where('email', $email)->exists())->toBeFalse();
    });

    it('runs a unit of work again when the database picked it as a deadlock victim', function (int $deadlocks, int $expectedAttempts, bool $succeeds): void {
        // Arrange
        // A connection of its own: the test's wrapping transaction would turn the retry into a rethrow.
        config(['database.connections.deadlocking' => ['driver' => 'sqlite', 'database' => ':memory:']]);
        $runner = new DatabaseTransactionRunner(DB::connection('deadlocking'));
        $result = fake()->word();
        $attempts = 0;

        // Act
        $run = function () use ($runner, $result, $deadlocks, &$attempts): string {
            return $runner->run(function () use ($result, $deadlocks, &$attempts): string {
                if (++$attempts <= $deadlocks) {
                    throw new PDOException('Deadlock found when trying to get lock; try restarting transaction');
                }

                return $result;
            });
        };
        $outcome = $succeeds ? $run() : rescue($run, report: false);

        // Assert
        expect($attempts)->toBe($expectedAttempts)
            ->and($outcome)->toBe($succeeds ? $result : null);
    })->with([
        'once' => [1, 2, true],
        'twice' => [2, 3, true],
        'three times, then it gives up' => [3, 3, false],
    ]);
});
