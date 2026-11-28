# Get started

Every action takes **who acts** first: a `UserActor` for one of your users, a `SystemActor` for your application itself. Resolve actions from the container through their interfaces, the contract the package keeps stable.

```php
use LucasLaurens\EventBooking\Domain\Actors\{SystemActor, UserActor};
use LucasLaurens\EventBooking\Application\UseCases\Event\{CreateEventInput, EventMustBeCreatable, EventMustBePublishable};
use LucasLaurens\EventBooking\Application\UseCases\Booking\{BookingMustBeCancellable, EventMustBeBookable};
use LucasLaurens\EventBooking\Application\UseCases\Payment\{DepositPaymentMustBeStartable, PaymentMustBeConfirmed};

$owner = UserActor::ofUser($request->user()->id);

// 1. The owner creates a draft: amounts are integers in cents.
$event = app(EventMustBeCreatable::class)->handle($owner, new CreateEventInput(
    name: 'Summer concert',
    scheduledAt: now()->addMonth(),
    price: 25_000,
    deposit: 5_000,
    capacity: 120,
    location: 'Lyon, Place Bellecour',
));

// 2. The owner publishes it.
app(EventMustBePublishable::class)->handle($owner, $event->id);

// 3. Someone books a spot: the booking is pending until the deposit is paid.
$participant = UserActor::ofUser($otherUser->id);
$booking = app(EventMustBeBookable::class)->handle($participant, $event->id);

// 4. The participant pays the deposit through your payment provider.
$started = app(DepositPaymentMustBeStartable::class)->handle($participant, $booking->id);

// 5. Your provider reports the money arrived (a webhook, say): only your application may confirm it.
app(PaymentMustBeConfirmed::class)->handle(new SystemActor(), $started->paymentId, $providerReference);

// 6. The participant cancels: refunded through your provider before the cancellation window, deposit kept inside it.
app(BookingMustBeCancellable::class)->handle($participant, $booking->id, 'Cannot make it');
```

Step 5 activates the booking. See [Payments](payments.md) for the provider adapter and the failure report. Step 6 stores the refund and asks your provider for it; listen to `RefundRequested` to tell the participant (see [Events](events.md)). Let the scheduled `event-booking:sweep` finish the event once its day is over.
