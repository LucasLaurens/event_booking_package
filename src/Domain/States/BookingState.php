<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\States;

use Spatie\ModelStates\{State, StateConfig};
use Spatie\ModelStates\Exceptions\InvalidConfig;
use LucasLaurens\EventBooking\Domain\Entities\Booking;
use LucasLaurens\EventBooking\Domain\Enums\BookingStatus;

/**
 * @extends State<Booking>
 */
abstract class BookingState extends State
{
    abstract public static function status(): BookingStatus;

    /**
     * @throws InvalidConfig
     */
    public static function config(): StateConfig
    {
        // todo: active to draft
        return parent::config()
            ->default(BookingDraftState::class)
            ->allowTransition(BookingDraftState::class, BookingActiveState::class)
            ->allowTransition(BookingActiveState::class, BookingDoneState::class)
            ->allowTransition(BookingActiveState::class, BookingCancelledState::class);
    }
}
