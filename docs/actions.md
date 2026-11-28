# Actions

Resolve every action from the container. The first argument is always **who acts**: a `LucasLaurens\EventBooking\Domain\Actors\UserActor` (`UserActor::ofUser($id)`) or a `LucasLaurens\EventBooking\Domain\Actors\SystemActor`. Amounts are integers in cents. Every refusal is a subclass of `LucasLaurens\EventBooking\Domain\Exceptions\EventBookingException`; catch that to handle them all.

## Events

### `LucasLaurens\EventBooking\Application\UseCases\Event\CreateEventAction`

`handle(UserActor $owner, CreateEventInput $input): EventResponse` creates a draft owned by `$owner`. Every spot starts free. Leave `cancellationWindowHours` / `pendingExpiryHours` null to use the configured defaults.

Refuses: `InvalidEventDetails` (name 3 to 255 characters, description and location up to 255, cancellation window not negative, pending expiry at least 1 hour), `InvalidAmount` (negative amount, deposit above the price), `InvalidCapacity` (no spot), `ScheduleInPast`.

### `LucasLaurens\EventBooking\Application\UseCases\Event\UpdateEventAction`

`handle(UserActor $owner, UpdateEventInput $input): EventResponse` revises the event as a whole. Drafts are fully editable. Published events keep their price and deposit once someone booked, and their capacity never drops below the taken spots. Moving a published event announces `EventRescheduled`.

Refuses: `NotEventOwner`, `EventFrozen` (closed or done), `PriceFrozen`, `InvalidCapacity`, `ScheduleInPast`, plus the store refusals.

### `LucasLaurens\EventBooking\Application\UseCases\Event\PublishEventAction`

`handle(UserActor $owner, int $eventId): void`. Refuses: `NotEventOwner`, `PastEventNotPublishable`, `InvalidTransition`.

### `LucasLaurens\EventBooking\Application\UseCases\Event\CloseEventAction`

`handle(UserActor $owner, int $eventId, string $reason = ''): void` closes a published event and cancels its pending and active bookings in the same transaction, refunded in full. Refuses: `NotEventOwner`, `InvalidTransition` (a draft cannot be closed, a closed event is final).

### `LucasLaurens\EventBooking\Application\UseCases\Event\FinishEventAction`

`handle(Actor $actor, int $eventId): void`, by the system or the owner, once the event's day is over: active bookings become done, bookings never paid are cancelled. The sweep command calls it for you. Refuses: `NotEventOwner`, `EventNotYetPassed`, `InvalidTransition`.

### `LucasLaurens\EventBooking\Application\UseCases\Event\FinishDueEventsAction`

`handle(SystemActor $system): int` finishes every published event whose day is over and returns how many. The sweep command calls it for you.

## Bookings

### `LucasLaurens\EventBooking\Application\UseCases\Booking\BookEventAction`

`handle(UserActor $participant, int $eventId): BookingResponse` books one spot. The booking is pending, or active straight away when the event asks no deposit. Bookable until the event starts.

Refuses: `EventNotBookable` (not published), `EventAlreadyPassed` (already started), `EventFullyBooked`, `OwnerCannotBook`, `AlreadyBooked` (one pending or active booking per participant and event).

### `LucasLaurens\EventBooking\Application\UseCases\Booking\RecordDepositPaymentAction`

`handle(SystemActor $host, int $bookingId, int $amountInCents): BookingResponse` activates a pending booking once **your payment gateway confirmed** the deposit. Never expose it to end users: only the system actor may call it.

Refuses: `DepositMismatch` (not the exact deposit), `InvalidTransition` (not pending).

### `LucasLaurens\EventBooking\Application\UseCases\Booking\CancelBookingAction`

`handle(UserActor $actor, int $bookingId, string $reason = ''): void`, by the participant or the event owner. The spot goes back to the event and the refund due is recorded (see [Transitions](transitions.md)).

Refuses: `NotBookingParty`, `InvalidTransition`.

### `LucasLaurens\EventBooking\Application\UseCases\Booking\ExpirePendingBookingsAction`

`handle(SystemActor $system): int` cancels every unpaid booking whose pending expiry ran out (never beyond the event start) and returns how many. The sweep command calls it for you.

## Payments

### `LucasLaurens\EventBooking\Application\UseCases\Payment\StartDepositPaymentAction`

`handle(UserActor $participant, int $bookingId): StartedPaymentResponse` starts paying the deposit of a pending booking through your payment provider (see [Payments](payments.md)). The amount is the event deposit, the currency the configured one. The payment is committed before the provider is asked; the response carries the payment id and the provider's handle, which the package never stores. A new call starts a new payment, even while another is pending.

Refuses: `NotBookingParticipant` (only the participant pays, not the owner), `PaymentNotStartable` (the booking is not pending, its pending expiry ran out, or the event asks no deposit), `PaymentProviderUnavailable` (the provider threw; the payment is marked failed with `provider_error`, start a new one).

## Personal data (GDPR)

### `LucasLaurens\EventBooking\Application\UseCases\Gdpr\ForgetUserAction`

`handle(SystemActor $host, int $userId): void`. Call it **before deleting the user** in your application. It cancels their open bookings as if they cancelled them, closes their upcoming events, deletes their drafts, and unlinks them from every remaining record, which stays pseudonymised (see [ADR 0003](adr/0003-anonymised-records-keep-a-null-user.md)). Safe to run again.

### `LucasLaurens\EventBooking\Application\UseCases\Gdpr\ExportUserDataAction`

`handle(SystemActor $host, int $userId): UserDataExport` returns the user's bookings and owned events as response models, for an access or portability request.
