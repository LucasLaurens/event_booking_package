<?php

declare(strict_types=1);

return [
    /*
     * The host application's user model. Owners and participants are instances of it.
     */
    'user_model' => 'App\\Models\\User',

    /*
     * Replace a package model by a class extending it.
     */
    'models' => [
        'event' => LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\EventRecord::class,
        'booking' => LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\BookingRecord::class,
    ],

    /*
     * Change these before running the migrations when they clash with existing tables.
     */
    'table_names' => [
        'events' => 'events',
        'bookings' => 'bookings',
        'payments' => 'payments',
        'refunds' => 'refunds',
    ],

    /*
     * Every amount is stored in minor units (cents) of this currency.
     */
    'currency' => 'EUR',

    /*
     * The class moving money, implementing the PaymentProvider port, resolved from the container so
     * it may receive its API keys by injection. The manual provider sends nothing: you confirm
     * each payment yourself.
     */
    'payment_provider' => LucasLaurens\EventBooking\Infrastructure\Payments\ManualPaymentProvider::class,

    /*
     * Hours before an event during which a participant who cancels keeps no refund of the deposit.
     * An owner may override it per event.
     */
    'cancellation_window_hours' => 48,

    /*
     * Hours after which a booking whose deposit is still unpaid is cancelled. An owner may override
     * it per event; it never goes beyond the event start.
     */
    'pending_expiry_hours' => 24,
];
