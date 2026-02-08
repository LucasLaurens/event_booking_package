<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\States\Booking;

use Spatie\ModelStates\{State, StateConfig};
use Spatie\ModelStates\Exceptions\InvalidConfig;
use LucasLaurens\EventBooking\Domain\Entities\Booking;

/**
 * @extends State<Booking>
 */
abstract class BookingState extends State
{
    /** @return array<int, string> */
    public static function stateList(): array
    {
        return [
            BookingPendingState::$name,
            BookingActiveState::$name,
            BookingDoneState::$name,
            BookingCancelledState::$name,
        ];
    }

    /**
     * @throws InvalidConfig
     */
    public static function config(): StateConfig
    {
        // todo: active to draft
        return parent::config()
            ->default(BookingPendingState::class)
            ->allowTransition(BookingPendingState::class, BookingActiveState::class)
            ->allowTransition(BookingActiveState::class, BookingDoneState::class)
            ->allowTransition(BookingActiveState::class, BookingCancelledState::class);
    }
}
