# Installation

## Requirements

- PHP 8.2 to 8.6
- Laravel 12 (12.71 or later) or 13 (13.40 or later)

## Install

The package is not on Packagist: declare its GitHub repository, then require it.

```bash
composer config repositories.event-booking vcs https://github.com/LucasLaurens/event_booking_package
composer require lucaslaurens/event_booking_package:^1.1
```

The service provider is discovered automatically.

## Publish the configuration and the migrations

```bash
php artisan vendor:publish --tag=event-booking-config
php artisan vendor:publish --tag=event-booking-migrations
```

Before migrating, open `config/event-booking.php`:

- point `user_model` at your user model;
- if your application already has an `events`, `bookings`, `payments` or `refunds` table, rename them under `table_names`;
- point `payment_provider` at your adapter, or keep the manual one (see [Payments](payments.md)).

Then:

```bash
php artisan migrate
```

The migrations reference your users table with `RESTRICT` foreign keys: a user who still owns events or bookings cannot be deleted until the package forgot them (see `ForgetUserAction` in [Actions](actions.md)).

## Schedule the sweep

One command keeps bookings, events, payments and refunds moving without anyone calling an action. Each run, in this order:

1. expires the pending bookings whose deposit was not paid in time;
2. finishes the published events whose day is over;
3. abandons the pending payments whose booking no longer waits for them (expired, cancelled, activated by another payment, done): they are marked `failed` with the reason `abandoned` and `PaymentFailed` is announced. Do not tell the participant about this reason: they left, or already paid. A success your provider reports later still applies and is refunded in full (see [Payments](payments.md#abandoned-payments));
4. requests again, under the same id, the refunds your provider has not accepted yet, at most 100 per run, oldest first.

It prints how many of each it handled. Schedule it in `routes/console.php`:

```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('event-booking:sweep')->hourly()->withoutOverlapping();
```

`withoutOverlapping()` keeps a slow run, waiting on your provider, from starting alongside the next one. It catches up on every run it missed and changes nothing when run twice. The pending expiry of a booking bounds how long a payment waits before it is abandoned: there is no separate setting.
