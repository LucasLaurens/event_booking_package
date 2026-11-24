# Transitions

States are enums: `LucasLaurens\EventBooking\Domain\Statuses\EventStatus` and `LucasLaurens\EventBooking\Domain\Statuses\BookingStatus`. Any other move raises `InvalidTransition`.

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
| pending | active | `RecordDepositPaymentAction` with the exact deposit, or straight away when the deposit is 0 |
| pending | cancelled | `CancelBookingAction` (participant or owner), the pending expiry, or the end of the event |
| active | cancelled | `CancelBookingAction`, or closing the event |
| active | done | the end of the event |

## Refund due on cancellation

| Who cancels | When | Refund due |
|---|---|---|
| the participant | before the cancellation window | everything paid |
| the participant | inside the cancellation window | nothing, the deposit is kept |
| the owner (or closing the event) | any time | everything paid |
| expiry or end of event (unpaid booking) | any time | nothing was paid |
