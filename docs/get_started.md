# Get started

Every action takes **who acts** first: a `UserActor` for one of your users, a `SystemActor` for your application itself. Resolve actions from the container.

```php
use LucasLaurens\EventBooking\Domain\Actors\{SystemActor, UserActor};
use LucasLaurens\EventBooking\Application\UseCases\Event\PublishAction;
use LucasLaurens\EventBooking\Application\UseCases\Event\Store\{EventStoringInput, StoreAction as StoreEventAction};
use LucasLaurens\EventBooking\Application\UseCases\Booking\Store\StoreAction as BookEventAction;
use LucasLaurens\EventBooking\Application\UseCases\Booking\{CancelAction, RecordDepositPaymentAction};

$owner = UserActor::ofUser($request->user()->id);

// 1. The owner creates a draft: amounts are integers in cents.
$event = app(StoreEventAction::class)->handle($owner, new EventStoringInput(
    name: 'Summer concert',
    scheduledAt: now()->addMonth(),
    price: 25_000,
    deposit: 5_000,
    threshold: 120,          // capacity
    location: 'Lyon, Place Bellecour',
));

// 2. The owner publishes it.
app(PublishAction::class)->handle($owner, $event->id);

// 3. Someone books a spot: the booking is pending until the deposit is paid.
$participant = UserActor::ofUser($otherUser->id);
$booking = app(BookEventAction::class)->handle($participant, $event->id);

// 4. Your payment flow confirmed the deposit: only your application may record it.
app(RecordDepositPaymentAction::class)->handle(new SystemActor(), $booking->id, 5_000);

// 5. The participant cancels: refunded before the cancellation window, deposit kept inside it.
app(CancelAction::class)->handle($participant, $booking->id, 'Cannot make it');
```

Listen to `BookingCancelled` to refund what it says (see [Events](events.md)). Let the scheduled `event-booking:sweep` finish the event once its day is over.
