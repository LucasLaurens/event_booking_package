<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Tests\Integration\RenamedTablesTestCase;
use LucasLaurens\EventBooking\Application\UseCases\Event\CreateEventInput;
use LucasLaurens\EventBooking\Application\UseCases\Event\CreateEventAction;

uses(RenamedTablesTestCase::class, RefreshDatabase::class);

it('stores events in the table the host configured', function (): void {
    // Arrange
    $owner = User::factory()->create();
    $name = fake()->words(3, true);

    // Act
    app(CreateEventAction::class)->handle(UserActor::ofUser($owner->id), new CreateEventInput(
        name: $name,
        scheduledAt: now()->addMonth(),
        price: fake()->numberBetween(2_500, 5_000),
        deposit: fake()->numberBetween(500, 2_000),
        capacity: 10,
    ));

    // Assert
    $this->assertDatabaseHas(RenamedTablesTestCase::EVENTS_TABLE, ['name' => $name]);
});
