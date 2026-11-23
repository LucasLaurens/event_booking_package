<?php

declare(strict_types=1);

arch('package code is free of debugging and deprecated PHP functions')
    ->preset()->php();

arch('package code avoids insecure PHP functions')
    ->preset()->security();

// Allow-list, each entry with its reason:
// - Domain\Entities: Eloquent models need protected methods and stay extendable by hosts (config
//   `event-booking.models`); they move to Infrastructure in #38.
// - Domain\States: abstract bases required by spatie/laravel-model-states, replaced by enums in #37.
// - Tests: the base test case is abstract by nature.
arch('package classes are final, strictly typed and strictly compared')
    ->preset()->strict()
    ->ignoring([
        'LucasLaurens\EventBooking\Domain\Entities',
        'LucasLaurens\EventBooking\Domain\States',
        'LucasLaurens\EventBooking\Tests',
    ]);
