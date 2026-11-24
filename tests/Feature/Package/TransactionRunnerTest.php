<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\Application\Ports\TransactionRunner;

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
});
