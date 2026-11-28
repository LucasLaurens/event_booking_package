# Configuration

Published to `config/event-booking.php`.

| Key | Default | Meaning |
|---|---|---|
| `user_model` | `App\Models\User` | Your user model. Owners and participants are instances of it. |
| `models.event` | the package event record | Storage class, open to extension. Replace it with a class **extending** it only to add storage behaviour (casts, observers). |
| `models.booking` | the package booking record | Same, for bookings. |
| `table_names.events` | `events` | Change before migrating if the name is taken. |
| `table_names.bookings` | `bookings` | Same. |
| `table_names.payments` | `payments` | Same (see [Storage](storage.md)). |
| `table_names.refunds` | `refunds` | Same. |
| `currency` | `EUR` | Every amount is an integer in minor units (cents) of this currency. Each payment keeps the currency it was started in. |
| `payment_provider` | the manual payment provider | Your class implementing the `PaymentProvider` port, resolved from the container so it may receive its API keys by injection (see [Payments](payments.md)). |
| `cancellation_window_hours` | `48` | Default window before an event during which a participant who cancels is not refunded. Each event may set its own, frozen once someone booked. At most 8,760 (one year). |
| `pending_expiry_hours` | `24` | Default delay after which an unpaid booking is cancelled. Each event may set its own; it never runs beyond the event start. At most 8,760 (one year). |

The default payment provider is `LucasLaurens\EventBooking\Infrastructure\Payments\ManualPaymentProvider`: it sends nothing and you report each payment yourself.

The default records are `LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\EventRecord` and `LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\BookingRecord`.
