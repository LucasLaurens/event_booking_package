<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\States\Event;

use LucasLaurens\EventBooking\Domain\Entities\Event;
use Spatie\ModelStates\{Exceptions\InvalidConfig, State, StateConfig};

/**
 * @extends State<Event>
 */
abstract class EventState extends State
{
    /** @return array<int, string> */
    public static function stateList(): array
    {
        return [
            EventDraftState::$name,
            EventPublishedState::$name,
            EventDoneState::$name,
            EventCancelledState::$name,
        ];
    }

    /**
     * @throws InvalidConfig
     */
    public static function config(): StateConfig
    {
        return parent::config()
            ->default(EventDraftState::class)
            ->allowTransition(EventDraftState::class, EventPublishedState::class)
            ->allowTransition(EventPublishedState::class, EventDoneState::class)
            ->allowTransition(EventPublishedState::class, EventCancelledState::class);
    }
}
