# Transitions

States are enums: `LucasLaurens\EventBooking\Domain\Statuses\EventStatus`, `LucasLaurens\EventBooking\Domain\Statuses\BookingStatus`, `LucasLaurens\EventBooking\Domain\Statuses\PaymentStatus` and `LucasLaurens\EventBooking\Domain\Statuses\RefundStatus`. Any other move raises `InvalidTransition`.

## Event

| From | To | Through |
|---|---|---|
| draft | published | `PublishEventAction`, by the owner, only while the date is in the future |
| published | closed | `CloseEventAction`, by the owner; its pending and active bookings are cancelled and refunded in full |
| published | done | `FinishEventAction` or the sweep, once the event's day is over |

Closed and done are final: the event can no longer be updated.

## Booking

| From | To | Through |
|---|---|---|
| pending | active | `ConfirmPaymentAction`, once a payment of the deposit succeeded, or straight away when the deposit is 0 |
| pending | cancelled | `CancelBookingAction` (participant or owner), the pending expiry, or the end of the event |
| active | cancelled | `CancelBookingAction`, or closing the event |
| active | done | the end of the event |

## Payment

| From | To | Through |
|---|---|---|
| pending | succeeded | `ConfirmPaymentAction`; activates the booking while it is pending, otherwise refunds the payment in full and leaves the booking as it is |
| pending | failed | `FailPaymentAction`, or `StartDepositPaymentAction` when the provider is unavailable |
| failed | succeeded | `ConfirmPaymentAction`: money that arrives after a reported failure still counts |

Succeeded is final. A failure reported once the outcome is known is ignored rather than refused, and so is a confirmation repeating the same provider reference.

## Refund

| From | To | |
|---|---|---|
| pending | succeeded | `ConfirmRefundAction`: the provider handed the money back |
| pending | failed | `FailRefundAction`: the provider could not |

Both are final: `RetryRefundAction` tries a failed refund again as a new refund, so every attempt stays in the history. A failure reported once the outcome is known is ignored, and so is a confirmation repeating the same provider reference; a success reported on a failed refund throws `InvalidTransition`.

## Refund due on cancellation

| Who cancels | When | Refund due |
|---|---|---|
| the participant | before the cancellation window | everything paid |
| the participant | inside the cancellation window | nothing, the deposit is kept |
| the owner (or closing the event) | any time | everything paid |
| expiry or end of event (unpaid booking) | any time | nothing was paid |

A positive refund due is handed back through your payment provider as a refund (see [Payments](payments.md)).
