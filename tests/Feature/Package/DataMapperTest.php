<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\States\EventStatus;
use LucasLaurens\EventBooking\Application\UseCases\Event\EventResponse;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Models\Event;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\EventMapper;

describe('Data mapper', function (): void {
    it('turns an event the host queried into a response', function (): void {
        // Arrange
        $event = Event::factory()->create(['state' => EventStatus::Published, 'location' => fake()->address()]);
        $queried = Event::query()->published()->firstOrFail();

        // Act
        $response = app(EventMapper::class)->toResponse($queried);

        // Assert
        expect($response)->toBeInstanceOf(EventResponse::class)
            ->and($response->id)->toBe($event->id)
            ->and($response->name)->toBe($event->name)
            ->and($response->location)->toBe($event->location)
            ->and($response->price)->toBe($event->price)
            ->and($response->deposit)->toBe($event->deposit)
            ->and($response->state)->toBe(EventStatus::Published)
            ->and($response->ownerId)->toBe($event->owner_id);
    });
});
