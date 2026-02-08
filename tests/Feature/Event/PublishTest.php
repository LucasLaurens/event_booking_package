<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Tests\Feature\Event;

use LucasLaurens\EventBooking\Application\UseCases\Event\CancelAction;
use LucasLaurens\EventBooking\Application\UseCases\Event\EventCancellingInput;
use LucasLaurens\EventBooking\Application\UseCases\Event\EventPublishingInput;
use LucasLaurens\EventBooking\Application\UseCases\Event\PublishAction;
use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Domain\Entities\User;
use LucasLaurens\EventBooking\Domain\States\Booking\BookingActiveState;
use LucasLaurens\EventBooking\Domain\States\Event\EventCancelledState;
use LucasLaurens\EventBooking\Domain\States\Event\EventDraftState;
use LucasLaurens\EventBooking\Domain\States\Event\EventPublishedState;

describe('Publish an event', function (): void {
    it('successfully publish an event', function (): void {
        // Arrange
        /** @var User $owner */
        $owner = User::factory()->create();
        /** @var Event $ownerEventList */
        $ownerEventList = Event::factory()
            ->for($owner, 'owner')
            ->create();
        
        // Act
        app(PublishAction::class)->handle(
            new EventPublishingInput(
                $ownerEventList
            )
        );
        
        // Assert
        $this->assertDatabaseCount('events', 1);
        $this->assertDatabaseHas('events', [
            'name' => $ownerEventList->name,
            'scheduled_at' => $ownerEventList->scheduled_at
                ->format('Y-m-d H:i:s'),
            'state' => EventPublishedState::$name,
        ]);
    });
});
