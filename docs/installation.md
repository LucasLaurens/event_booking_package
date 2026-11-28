# Installation

## Requirements

- PHP 8.2 to 8.6
- Laravel 12 (12.71 or later) or 13 (13.40 or later)

## Install

```bash
composer require lucaslaurens/event_booking_package
```

The service provider is discovered automatically.

## Publish the configuration and the migrations

```bash
php artisan vendor:publish --tag=event-booking-config
php artisan vendor:publish --tag=event-booking-migrations
```

Before migrating, open `config/event-booking.php`:

- point `user_model` at your user model;
- if your application already has an `events`, `bookings` or `payments` table, rename them under `table_names`;
- point `payment_provider` at your adapter, or keep the manual one (see [Payments](payments.md)).

Then:

```bash
php artisan migrate
```

The migrations reference your users table with `RESTRICT` foreign keys: a user who still owns events or bookings cannot be deleted until the package forgot them (see `ForgetUserAction` in [Actions](actions.md)).

## Schedule the sweep

Events are finished at the end of their day and unpaid bookings expire through one command. Schedule it in `routes/console.php`:

```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('event-booking:sweep')->hourly();
```

It catches up on every run it missed and changes nothing when run twice.
