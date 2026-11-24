# Configuration

Published to `config/event-booking.php`.

| Key | Default | Meaning |
|---|---|---|
| `user_model` | `App\Models\User` | Your user model. Owners and participants are instances of it. |
| `models.event` | the package event record | Storage class, internal. Replace it with a class **extending** it only to add storage behaviour (casts, observers). |
| `models.booking` | the package booking record | Same, for bookings. |
| `table_names.events` | `events` | Change before migrating if the name is taken. |
| `table_names.bookings` | `bookings` | Same. |
| `currency` | `EUR` | Every amount is an integer in minor units (cents) of this currency. |
| `cancellation_window_hours` | `48` | Default window before an event during which a participant who cancels is not refunded. Each event may set its own. |
| `pending_expiry_hours` | `24` | Default delay after which an unpaid booking is cancelled. Each event may set its own; it never runs beyond the event start. |

The default records are `LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\EventRecord` and `LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\BookingRecord`.
