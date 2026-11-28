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

If your provider throws, the payment is marked `failed` with the reason `provider_error` and the exception message, `PaymentFailed` is announced and the action throws `PaymentProviderUnavailable`. The participant simply starts again: a new attempt is a new payment. A crash between steps 1 and 2 leaves a `pending` payment the provider never heard of; nothing is replayed.

Until the package records the outcome of a payment itself, activate the booking with `RecordDepositPaymentAction` once your provider reports the deposit was received.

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

`LucasLaurens\EventBooking\Infrastructure\Payments\ManualPaymentProvider` is the default. Its name is `manual`, it sends nothing anywhere and returns an empty handle. Use it while you collect deposits offline (cash, bank transfer) and report each payment yourself once the money arrived.
