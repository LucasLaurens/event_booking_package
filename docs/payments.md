# Payments

The package owns the payment rules (who pays what, statuses, domain events) while moving money stays behind a port your application implements for the provider it chose (see [ADR 0005](adr/0005-the-package-owns-payment-logic-behind-a-provider-port.md)). The flow is always two-step: the package starts a payment and receives an opaque handle, then your application reports the outcome.

## Starting a deposit payment

Call `LucasLaurens\EventBooking\Application\UseCases\Payment\StartDepositPaymentAction` for the participant (see [Actions](actions.md)):

```php
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Application\UseCases\Payment\DepositPaymentMustBeStartable;

$started = app(DepositPaymentMustBeStartable::class)->handle(UserActor::ofUser($user->id), $bookingId);

return redirect()->away($started->handle->values['redirect_url']);
```

1. The payment is stored `pending` and committed, for the event deposit in the configured currency, under an id the package generates (a UUIDv7).
2. Your provider is asked to collect it.
3. `PaymentStarted` is announced and the action returns the payment id with the provider's handle.

If your provider throws, the payment is marked `failed` with the reason `provider_error` and the exception message, `PaymentFailed` is announced and the action throws `PaymentProviderUnavailable`. An outcome your provider reported before it threw stays: a payment confirmed meanwhile keeps its success and its booking. The participant simply starts again: a new attempt is a new payment. A crash between steps 1 and 2 leaves a `pending` payment the provider never heard of; nothing is replayed.

## Reporting the outcome

Your provider tells you how a payment ended, usually through a webhook carrying the `paymentId` you sent as metadata. Report it as the system:

```php
use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use LucasLaurens\EventBooking\Domain\ValueObjects\PaymentFailureReason;
use LucasLaurens\EventBooking\Domain\Exceptions\{ConflictingProviderReference, PaymentNotFound};
use LucasLaurens\EventBooking\Application\UseCases\Payment\{PaymentMustBeConfirmed, PaymentMustBeFailed};

try {
    match ($webhook->type) {
        'payment.succeeded' => app(PaymentMustBeConfirmed::class)->handle(new SystemActor(), $webhook->paymentId, $webhook->reference),
        'payment.failed' => app(PaymentMustBeFailed::class)->handle(
            new SystemActor(),
            $webhook->paymentId,
            PaymentFailureReason::tryFrom($webhook->code) ?? PaymentFailureReason::Unknown,
            $webhook->message,
            $webhook->reference,
        ),
        default => null,
    };
} catch (PaymentNotFound) {
    // Not a payment of the package: acknowledge it.
} catch (ConflictingProviderReference $conflict) {
    report($conflict); // A human looks; nothing was changed.
}

return response()->noContent();
```

- **A success** marks the payment `succeeded`, even after a reported failure, and activates the booking while it is still pending. `PaymentSucceeded` is announced, then `BookingActivated`. On a booking already active or cancelled, the payment is refunded in full instead (see [Refunds of a late success](#refunds-of-a-late-success)).
- **A failure** marks a pending payment `failed` with the reason you mapped from your provider's answer, its raw message and, when it assigned one, its reference. `PaymentFailed` is announced. The booking stays pending: the participant may start a new payment until its pending expiry runs out.
- **Repeated and late reports** are safe: confirming again with the same reference changes nothing, and a failure reported after a success, or twice, is ignored. Neither announces anything.
- **Oversize reports** never fail the webhook: a reference longer than 255 bytes and a raw message longer than 65,535 bytes are cut on whole characters before they are stored and announced (see [Storage](storage.md)). A repeated report of the same oversize reference still matches.
- **`PaymentNotFound`** means the package started no payment with that id: acknowledge the webhook. **`ConflictingProviderReference`** means the provider already gave this payment another reference: nothing is changed, alert a human.

With a hosted checkout, a declined card is not the end: the participant may try another one on the same page, and only the expiry of the checkout ends the payment. Report the failure then, with `expired` or the last decline reason.

## Abandoned payments

A payment the provider never answers stays `pending`. Once its booking no longer waits for it (the pending expiry ran out, the booking was cancelled, another payment activated it, or the event took place), `event-booking:sweep` gives up on it: the payment is marked `failed` with the reason `abandoned`, an empty raw message and the provider reference it had, and `PaymentFailed` is announced. Your provider is not called. `abandoned` is the package's decision, never your provider's, so do not notify the participant for it.

If your provider reports a success later, it still applies: the payment becomes `succeeded`, the booking keeps its status and the money is refunded in full (see [Refunds of a late success](#refunds-of-a-late-success)).

## Refunds on cancellation

When `CancelBookingAction` leaves a positive refund due (the participant cancelling before the window, the owner cancelling, a forgotten participant), the package hands it back itself:

1. In the transaction of the cancellation, a `pending` refund of the payment that activated the booking is stored under a new UUIDv7, with the cause `booking_cancelled`. Pending and succeeded refunds of a payment never exceed it: the cancellation throws `RefundExceedsPayment` rather than refund too much.
2. Once committed, your provider's `requestRefund()` is called with that id. When it returns, the refund is marked requested (`requested_at`), unless it is no longer pending: an outcome your provider reported before it returned, through its webhook or by calling `ConfirmRefundAction` or `FailRefundAction` itself, stays.
3. `BookingCancelled` is announced, then `RefundRequested`.

If your provider throws, the cancellation still stands and the refund stays not requested: the refunds table is the outbox, and `event-booking:sweep` asks again with the same id. Your provider reports how the refund ended.

## Refunds when an event closes

`CloseEventAction` refunds every paid booking of the event in full, through the same steps:

1. One transaction closes the event, cancels its open bookings and stores a `pending` refund for each paid one, with the cause `booking_cancelled`. Either the event is closed with all its refunds recorded, or nothing changes: a refund that would exceed its payment throws `RefundExceedsPayment` and the event stays published.
2. Once committed, `EventClosed` and every `BookingCancelled` are announced, then each refund is requested from your provider and announced with `RefundRequested`, one by one.

A provider error on one refund leaves it not requested, for `event-booking:sweep` to ask again with the same id; the loop goes on with the others and the action does not throw. A timeout or a crash in the middle of the loop is just as safe. Forgetting an owner (`ForgetUserAction`) closes their upcoming events the same way.

The work grows with the bookings of the event, one provider call per paid booking. For large events, call the action from a queued job of your application rather than from the request, so a slow provider never holds the owner's page. The package ships no job.

Follow the progress with the refund domain events, or read where the refunds of an event stand with `EventQueries::summarizeRefundsOf()` (see [Querying](querying.md#refunds-of-an-event)).

With the manual adapter nothing is sent: confirm each refund yourself with `ConfirmRefundAction` once the money left, each transfer under its own reference.

## Refunds of a late success

A participant may pay twice (a second attempt while the first was still pending), or a payment may succeed after its booking was cancelled or expired. When `ConfirmPaymentAction` receives a success for a booking already active or cancelled, the package hands that money back itself:

1. In the transaction of the confirmation, the payment is marked `succeeded` and a `pending` refund of its whole amount is stored under a new UUIDv7, with the cause `payment_not_needed`. The booking keeps its status, its amount paid and its refund due.
2. Once committed, your provider's `requestRefund()` is called with that id, and the refund is marked requested when it returns.
3. `PaymentSucceeded` is announced, then `RefundRequested`.

A provider error leaves the refund not requested, for the package to ask again later with the same id; the confirmation still stands. Reporting the same success again refunds nothing more.

## Reporting a refund's outcome

Your provider tells you how a refund ended, carrying the `refundId` you passed as its idempotency key. Report it as the system, under the same rules as payments:

```php
use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use LucasLaurens\EventBooking\Domain\ValueObjects\RefundFailureReason;
use LucasLaurens\EventBooking\Domain\Exceptions\{ConflictingProviderReference, InvalidTransition, RefundNotFound};
use LucasLaurens\EventBooking\Application\UseCases\Payment\{RefundMustBeConfirmed, RefundMustBeFailed};

try {
    match ($webhook->type) {
        'refund.succeeded' => app(RefundMustBeConfirmed::class)->handle(new SystemActor(), $webhook->refundId, $webhook->reference),
        'refund.failed' => app(RefundMustBeFailed::class)->handle(
            new SystemActor(),
            $webhook->refundId,
            RefundFailureReason::tryFrom($webhook->code) ?? RefundFailureReason::Unknown,
            $webhook->message,
            $webhook->reference,
        ),
        default => null,
    };
} catch (RefundNotFound) {
    // Not a refund of the package: acknowledge it.
} catch (ConflictingProviderReference|InvalidTransition $conflict) {
    report($conflict); // A human looks; nothing was changed.
}
```

- **A success** marks a pending refund `succeeded` under the provider's reference. `RefundSucceeded` is announced.
- **A failure** marks a pending refund `failed` with the reason you mapped from your provider's answer (a `RefundFailureReason`), its raw message and, when it assigned one, its reference. `RefundFailed` is announced.
- **Repeated and late reports** are safe: confirming again with the same reference changes nothing, and a failure reported after a success, or twice, is ignored. Neither announces anything.
- **Both outcomes are final.** A success reported on a failed refund throws `InvalidTransition` and changes nothing: its retry may already be under way, so a human looks before money goes back twice.
- **`RefundNotFound`** means the package requested no refund with that id: acknowledge the webhook. **`ConflictingProviderReference`** means the provider already gave this refund another reference.

## Retrying a failed refund

A failed refund is never requested again. Call `RetryRefundAction` (or `RefundMustBeRetried`) as the system, once you fixed what made it fail (topped up your balance, or the participant gave new account details):

```php
use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use LucasLaurens\EventBooking\Application\UseCases\Payment\RefundMustBeRetried;

$retryId = app(RefundMustBeRetried::class)->handle(new SystemActor(), $failedRefundId);
```

It stores a new `pending` refund of the same payment and amount, under a new UUIDv7 and the cause `retry`, then asks your provider for it once committed and announces `RefundRequested`, exactly like a refund on cancellation. The failed refund stays in the history. It refuses with `RefundNotRetryable` when the refund has not failed, and with `RefundExceedsPayment` when the payment's pending and succeeded refunds leave too little, which also stops a failed refund of the whole payment from being retried twice. A failed refund of part of the payment is not linked to its retries, so retry it once: a second retry is refused only once the payment would be exceeded.

## Writing an adapter

Implement `LucasLaurens\EventBooking\Application\Ports\PaymentProvider` and name your class in `payment_provider` (see [Configuration](configuration.md)). It is resolved from the container, so it may receive its API keys by injection.

```php
use LucasLaurens\EventBooking\Application\Ports\PaymentProvider;
use LucasLaurens\EventBooking\Application\Payments\{PaymentHandle, PaymentRequest, RefundRequest};

final readonly class AcmePaymentProvider implements PaymentProvider
{
    public function __construct(private AcmeClient $acme)
    {
    }

    public function name(): string
    {
        return 'acme';
    }

    public function startPayment(PaymentRequest $request): PaymentHandle
    {
        $session = $this->acme->checkout(
            amount: $request->amountCents,
            currency: $request->currency,
            metadata: ['payment_id' => $request->paymentId],
            idempotencyKey: $request->paymentId,
            returnUrl: route('payments.return', $request->paymentId),
        );

        return new PaymentHandle(['redirect_url' => $session->url]);
    }

    public function requestRefund(RefundRequest $request): void
    {
        $this->acme->refund($request->paymentReference, $request->amountCents, idempotencyKey: $request->refundId);
    }
}
```

- **`name()`** is recorded on every payment and refund. A provider reference is unique per name, so keep it stable.
- **`startPayment()`** receives a `LucasLaurens\EventBooking\Application\Payments\PaymentRequest`. Send `paymentId` to your provider as metadata: your webhook reports the outcome with it. It is also the idempotency key, since a new attempt is always a new payment. Build return URLs from it yourself; the port carries none. Return what the participant's next step needs in a `LucasLaurens\EventBooking\Application\Payments\PaymentHandle` (a redirect URL, a client secret). The package never reads it, never stores it and never puts it in an event, because it may hold a secret. Throw on any provider error.
- **`requestRefund()`** receives a `LucasLaurens\EventBooking\Application\Payments\RefundRequest`. It must never refund twice for the same `refundId`, however long ago the first request was: the package may ask again with the same id. If your provider forgets idempotency keys after a while, look for an existing refund carrying the refund id before creating one. The outcome is reported later.

## The manual adapter

`LucasLaurens\EventBooking\Infrastructure\Payments\ManualPaymentProvider` is the default. Its name is `manual`, it sends nothing anywhere and returns an empty handle. Use it while you collect deposits offline (cash, bank transfer) and confirm each payment yourself with `ConfirmPaymentAction` once the money arrived, under a reference of your choice (a bank transfer id, a receipt number).
