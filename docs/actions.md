# Actions

Resolve every action from the container through the interface it implements (`CreateEventAction` implements `EventMustBeCreatable`, and so on), the contract the package keeps stable. The first argument is always **who acts**: a `LucasLaurens\EventBooking\Domain\Actors\UserActor` (`UserActor::ofUser($id)`) or a `LucasLaurens\EventBooking\Domain\Actors\SystemActor`. Amounts are integers in cents. Every refusal is a subclass of `LucasLaurens\EventBooking\Domain\Exceptions\EventBookingException`; catch that to handle them all. An unknown event or booking id raises `EventNotFound` or `BookingNotFound`, not Eloquent's `ModelNotFoundException`: map them to a 404 in your exception handler if your routes pass ids straight to the actions. The policies raise `UnsupportedUserIdentifier` for a user whose identifier is not an integer (see [Authorization](authorization.md)). `PaymentNotRefundable` is the only one no action is expected to throw: the package refunds succeeded payments only, and it guards that rule.

Every action locks the rows it changes in one order, the event, then the booking, then the payment, then the refund, so two actions never wait on each other. When the database still picks one as a deadlock victim, its transaction runs again, up to three times in all.

## Events

### `LucasLaurens\EventBooking\Application\UseCases\Event\CreateEventAction`

`handle(UserActor $owner, CreateEventInput $input): EventResponse` creates a draft owned by `$owner`. Every spot starts free. Leave `cancellationWindowHours` / `pendingExpiryHours` null to use the configured defaults.

Refuses: `InvalidEventDetails` (name 3 to 255 characters, description and location up to 255, cancellation window from 0 to `EventDetails::MAX_CANCELLATION_WINDOW_HOURS` (8,760, one year), pending expiry from 1 to `EventDetails::MAX_PENDING_EXPIRY_HOURS` (8,760)), `InvalidAmount` (negative amount, amount above `Money::MAX_CENTS` (2,147,483,647, what the `integer` columns hold), deposit above the price), `InvalidCapacity` (no spot, more than `Capacity::MAX_SPOTS` (1,000,000)), `ScheduleInPast`.

### `LucasLaurens\EventBooking\Application\UseCases\Event\UpdateEventAction`

`handle(UserActor $owner, UpdateEventInput $input): EventResponse` revises the event as a whole. Drafts are fully editable. Published events keep their price, deposit and cancellation window once someone booked, since participants booked under them, and their capacity never drops below the taken spots. Moving a published event announces `EventRescheduled`.

Refuses: `NotEventOwner`, `EventFrozen` (closed or done), `PriceFrozen`, `CancellationWindowFrozen`, `InvalidCapacity`, `ScheduleInPast`, plus the store refusals.

### `LucasLaurens\EventBooking\Application\UseCases\Event\PublishEventAction`

`handle(UserActor $owner, int $eventId): void`. Refuses: `NotEventOwner`, `PastEventNotPublishable`, `InvalidTransition`.

### `LucasLaurens\EventBooking\Application\UseCases\Event\CloseEventAction`

`handle(UserActor $owner, int $eventId, string $reason = ''): void` closes a published event, cancels its pending and active bookings and stores the refund of every paid one in the same transaction, then requests the refunds from your provider one by one (see [Payments](payments.md#refunds-when-an-event-closes)). Refuses: `NotEventOwner`, `InvalidTransition` (a draft cannot be closed, a closed event is final), `PaymentNotFound` (a paid booking has no succeeded payment), `RefundExceedsPayment` (a payment's pending and succeeded refunds would exceed it); on either refusal the event stays published.

### `LucasLaurens\EventBooking\Application\UseCases\Event\FinishEventAction`

`handle(Actor $actor, int $eventId): void`, by the system or the owner, once the event's day is over: active bookings become done, bookings never paid are cancelled. The sweep command calls it for you. Refuses: `NotEventOwner`, `EventNotYetPassed`, `InvalidTransition`.

### `LucasLaurens\EventBooking\Application\UseCases\Event\FinishDueEventsAction`

`handle(SystemActor $system): int` finishes every published event whose day is over and returns how many. The sweep command calls it for you.

## Bookings

### `LucasLaurens\EventBooking\Application\UseCases\Booking\BookEventAction`

`handle(UserActor $participant, int $eventId): BookingResponse` books one spot. The booking is pending, or active straight away when the event asks no deposit. Bookable until the event starts.

Refuses: `EventNotBookable` (not published), `EventAlreadyPassed` (already started), `EventFullyBooked`, `OwnerCannotBook`, `AlreadyBooked` (one pending or active booking per participant and event).

### `LucasLaurens\EventBooking\Application\UseCases\Booking\CancelBookingAction`

`handle(UserActor $actor, int $bookingId, string $reason = ''): void`, by the participant or the event owner. The spot goes back to the event and the refund due is recorded (see [Transitions](transitions.md)). A positive refund due is stored as a refund of the payment that activated the booking, in the same transaction, then requested from your provider once committed; a provider error never fails the cancellation (see [Payments](payments.md)).

Refuses: `NotBookingParty`, `InvalidTransition`, `PaymentNotFound` (a refund is due but the booking has no succeeded payment), `RefundExceedsPayment` (the payment's pending and succeeded refunds would exceed it).

### `LucasLaurens\EventBooking\Application\UseCases\Booking\ExpirePendingBookingsAction`

`handle(SystemActor $system): int` cancels every unpaid booking whose pending expiry ran out (never beyond the event start) and returns how many. The sweep command calls it for you.

## Payments

### `LucasLaurens\EventBooking\Application\UseCases\Payment\StartDepositPaymentAction`

`handle(UserActor $participant, int $bookingId): StartedPaymentResponse` starts paying the deposit of a pending booking through your payment provider (see [Payments](payments.md)). The amount is the event deposit, the currency the configured one. The payment is committed before the provider is asked; the response carries the payment id and the provider's handle, which the package never stores. A new call starts a new payment, even while another is pending.

Refuses: `NotBookingParticipant` (only the participant pays, not the owner), `PaymentNotStartable` (the booking is not pending, its pending expiry ran out, or the event asks no deposit), `PaymentProviderUnavailable` (the provider threw; the payment is marked failed with `provider_error`, unless your provider already reported its outcome, which stays; start a new one).

### `LucasLaurens\EventBooking\Application\UseCases\Payment\ConfirmPaymentAction`

`handle(SystemActor $host, string $paymentId, string $providerReference): void` records that **your provider reported the money arrived**, from `pending` or after a reported failure, and activates the booking when it is still pending. A booking already active or cancelled keeps its status, and the payment is refunded in full with the cause `payment_not_needed`. Never expose it to end users: only the system actor may call it. Confirming again with the same reference changes nothing, so a repeated webhook is harmless.

Refuses: `PaymentNotFound` (the package started no payment with that id: acknowledge the webhook, it is not ours), `ConflictingProviderReference` (the provider already gave this payment another reference: nothing is changed, alert a human), `DepositMismatch` (the payment is not the event deposit).

### `LucasLaurens\EventBooking\Application\UseCases\Payment\FailPaymentAction`

`handle(SystemActor $host, string $paymentId, PaymentFailureReason $reason, string $rawMessage, ?string $providerReference = null): void` records that **your provider reported the payment will bring no money**: the reason you mapped from its answer (a `LucasLaurens\EventBooking\Domain\ValueObjects\PaymentFailureReason`), its raw message, and its reference when it assigned one. Both are cut to their columns (see [Storage](storage.md)). The booking stays pending, so the participant may start a new payment. Only a pending payment takes a failure: one reported after a success, or reported twice, is ignored.

Refuses: `PaymentNotFound`.

### `LucasLaurens\EventBooking\Application\UseCases\Payment\ConfirmRefundAction`

`handle(SystemActor $host, string $refundId, string $providerReference): void` records that **your provider reported the money went back** (see [Payments](payments.md)). Only the system actor may call it. Confirming again with the same reference changes nothing.

Refuses: `RefundNotFound` (the package requested no refund with that id: acknowledge the webhook), `ConflictingProviderReference` (the provider already gave this refund another reference: nothing is changed, alert a human), `InvalidTransition` (the refund already failed, and both outcomes are final: alert a human).

### `LucasLaurens\EventBooking\Application\UseCases\Payment\FailRefundAction`

`handle(SystemActor $host, string $refundId, RefundFailureReason $reason, string $rawMessage, ?string $providerReference = null): void` records that **your provider reported the refund gave nothing back**: the reason you mapped from its answer (a `LucasLaurens\EventBooking\Domain\ValueObjects\RefundFailureReason`), its raw message, and its reference when it assigned one. Only a pending refund takes a failure: one reported after a success, or reported twice, is ignored.

Refuses: `RefundNotFound`.

### `LucasLaurens\EventBooking\Application\UseCases\Payment\RetryRefundAction`

`handle(SystemActor $host, string $refundId): string` tries a failed refund again: a new pending refund of the same payment and amount, with the cause `retry`, stored under a new id it returns, then requested from your provider once committed. The failed refund stays in the history. A provider error leaves the new refund not requested, as on cancellation.

Refuses: `RefundNotFound`, `RefundNotRetryable` (the refund is pending or succeeded), `RefundExceedsPayment` (the payment's pending and succeeded refunds would exceed it).

### `LucasLaurens\EventBooking\Application\UseCases\Payment\AbandonStalePaymentsAction`

`handle(SystemActor $system): int` marks `failed`, with the reason `abandoned` and an empty raw message, every pending payment whose booking is no longer pending, each in its own transaction under a row lock, and returns how many. The provider reference is kept when there is one; your provider is not called. `PaymentFailed` is announced for each. The sweep command calls it for you.

### `LucasLaurens\EventBooking\Application\UseCases\Payment\RequestUnsentRefundsAction`

`handle(SystemActor $system): int` asks your provider again, under the same id, for the pending refunds it has not accepted yet, and returns how many it accepted. One run asks for at most `RequestUnsentRefundsAction::BATCH_SIZE` (100) of them, oldest first; the rest wait for the next run, as does a refund the provider refused. The sweep command calls it for you.

## Personal data (GDPR)

### `LucasLaurens\EventBooking\Application\UseCases\Gdpr\ForgetUserAction`

`handle(SystemActor $host, int $userId): void`. Call it **before deleting the user** in your application. It cancels their open bookings as if they cancelled them, closes their upcoming events, deletes their drafts, and unlinks them from every remaining record, which stays pseudonymised (see [ADR 0003](adr/0003-anonymised-records-keep-a-null-user.md)). Their payments and refunds are kept for the legal retention, with the provider's raw message emptied and the failure reason kept (see [ADR 0004](adr/0004-payment-records-are-kept-pseudonymised-and-purged-by-the-host.md)). Safe to run again.

### `LucasLaurens\EventBooking\Application\UseCases\Gdpr\ExportUserDataAction`

`handle(SystemActor $host, int $userId): UserDataExport` returns the user's bookings, owned events, and the payments and refunds of their bookings as response models, for an access or portability request. Payments and refunds carry their amount, currency, status, dates and provider name, never the provider's reference or raw message.

### `LucasLaurens\EventBooking\Application\UseCases\Gdpr\PurgePaymentRecordsAction`

`handle(SystemActor $host, DateTimeImmutable $settledBefore): int` ends the legal retention of payment records: it deletes every payment, of any user, forgotten or not, that settled before `$settledBefore`, together with its refunds once all of them settled before that date too, and returns how many payments and refunds it deleted. A payment with a pending refund stays, and so does every payment of a booking still pending or active, whatever the date: cancelling that booking may still refund it. It announces no domain event. The package holds no retention period: you pick the date, since the period depends on your jurisdiction and activity (see [ADR 0004](adr/0004-payment-records-are-kept-pseudonymised-and-purged-by-the-host.md)).

Bookings are never purged: a forgotten user's booking stays pseudonymised while its payments exist, and your own records (invoices, logs) may still identify the person.

Call it from your scheduler, for example in `routes/console.php` with a ten-year retention:

```php
use Illuminate\Support\Facades\Schedule;
use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use LucasLaurens\EventBooking\Application\UseCases\Gdpr\PaymentRecordsMustBePurged;

Schedule::call(fn () => app(PaymentRecordsMustBePurged::class)->handle(
    new SystemActor(),
    now()->subYears(10)->toDateTimeImmutable(),
))->monthly();
```

It works in batches of `PurgePaymentRecordsAction::BATCH_SIZE` payments, each one transaction, so a run that stops halfway leaves whole payments and is simply run again.
