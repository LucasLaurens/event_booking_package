# Events

The actions announce what happened **after their transaction committed**, as plain objects implementing `LucasLaurens\EventBooking\Domain\DomainEvents\DomainEvent`. Listen to them with Laravel's dispatcher:

```php
use Illuminate\Support\Facades\Event;
use LucasLaurens\EventBooking\Domain\DomainEvents\RefundRequested;

Event::listen(function (RefundRequested $requested): void {
    // tell the participant of booking $requested->bookingId that $requested->amountCents are on their way back
});
```

| Event | Carries | When |
|---|---|---|
| `EventPublished` | `eventId` | an event became visible and bookable |
| `EventRescheduled` | `eventId` | a published event moved to a new date: tell its participants |
| `EventClosed` | `eventId` | the owner closed an event; one `BookingCancelled` follows per cancelled booking, then one `RefundRequested` per refund |
| `EventDone` | `eventId` | an event's day is over |
| `BookingCreated` | `bookingId`, `eventId`, `userId` | someone booked a spot |
| `BookingActivated` | `bookingId`, `eventId` | a payment of the deposit succeeded, or the event asks none |
| `BookingCancelled` | `bookingId`, `eventId`, `userId`, `refundDueCents`, `reason` | a booking will not be honoured; when `refundDueCents` is positive, the package refunds it itself and `RefundRequested` follows |
| `BookingDone` | `bookingId`, `eventId` | the booking's event took place |
| `PaymentStarted` | `paymentId`, `bookingId`, `eventId`, `amountCents`, `currency` | the provider took a payment request; never the handle, which may hold a secret |
| `PaymentSucceeded` | `paymentId`, `bookingId`, `eventId`, `amountCents`, `currency`, `provider`, `providerReference` | the provider reported the money arrived; `BookingActivated` follows when the booking waited for it, `RefundRequested` (cause `payment_not_needed`) when it did not |
| `PaymentFailed` | `paymentId`, `bookingId`, `eventId`, `amountCents`, `currency`, `reason`, `rawMessage`, `provider`, `providerReference` | a payment will bring no money; `providerReference` is null when the provider assigned none; with the reason `abandoned`, the sweep gave up waiting: do not notify the participant |
| `RefundRequested` | `refundId`, `bookingId`, `eventId`, `amountCents`, `currency`, `cause` | the package stored a refund and asks your provider for it: show it in progress; `cause` is a `RefundCause` (`booking_cancelled`, `payment_not_needed`, `retry`) |
| `RefundSucceeded` | `refundId`, `bookingId`, `eventId`, `amountCents`, `currency`, `cause`, `provider`, `providerReference` | the provider reported the money went back |
| `RefundFailed` | `refundId`, `bookingId`, `eventId`, `amountCents`, `currency`, `cause`, `reason`, `rawMessage`, `provider`, `providerReference` | a refund gave nothing back: retry it with `RetryRefundAction`; `reason` is a `RefundFailureReason`, `providerReference` is null when the provider assigned none |

`BookingCancelled::userId` is null only when the participant was already forgotten.

Events raised by one action are announced together, in the order the facts happened: `PaymentSucceeded` comes before the `BookingActivated` it causes, `BookingCancelled` or a late `PaymentSucceeded` before the `RefundRequested` it causes. A repeated or late report announces nothing.

When the provider cannot even start a payment, `PaymentFailed` (reason `provider_error`) is raised during the participant's own request, while the action throws `PaymentProviderUnavailable` to them: notify on one, not both.
