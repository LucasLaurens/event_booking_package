# Changelog

All notable changes to this package are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.1.0] - 2026-11-28

Hardening after the first audit: payment integrity under concurrency, input bounds, indexes and two behaviour changes listed under Changed.

### Added

- Indexes on `events` (`state`, `scheduled_at`) and (`owner_id`, `scheduled_at`) and on `bookings` (`event_id`, `state`), (`user_id`, `state`) and (`state`), in a new migration: the published listing, the sweep and the per-event and per-user lookups no longer scan whole tables. Hosts that already published the migrations copy only `2026_11_28_300000_add_query_indexes_to_events_and_bookings.php` into their migrations (see [Storage](docs/storage.md)): publishing again would duplicate every migration.

### Changed

- The package binds its ports and action interfaces in `register()` instead of `boot()`, so a binding your own service provider makes in its `register()` (a `PaymentProvider`, say) is no longer overridden.
- `CreateEventInput` and `UpdateEventInput` accept any `DateTimeInterface` as `scheduledAt`; Carbon instances keep working.
- `EventRecord` and `BookingRecord` are no longer marked `@internal`: hosts extend them through `event-booking.models` and the policies receive them.
- Behaviour change: once someone booked an event, `UpdateEventAction` refuses to change its cancellation window and throws the new `CancellationWindowFrozen`, as it already did for the price and deposit. An owner could otherwise widen the window after participants paid, so that their cancellation refunds nothing.
- Behaviour change: an unknown event or booking id now throws the new `EventNotFound` or `BookingNotFound`, both extending `EventBookingException`, instead of Eloquent's `ModelNotFoundException`. Hosts that relied on Laravel turning `ModelNotFoundException` into a 404 must map the new exceptions themselves.
- `EventRecord` is now fully guarded (`$fillable = []`) like the other records: filling it from an array throws `MassAssignmentException`. The package itself only writes it through `forceFill`.

### Fixed

- Upper bounds on event details: amounts above `Money::MAX_CENTS` (the 32-bit `integer` columns), capacities above `Capacity::MAX_SPOTS` (1,000,000) and cancellation windows or pending expiries above 8,760 hours (`EventDetails::MAX_CANCELLATION_WINDOW_HOURS`, `MAX_PENDING_EXPIRY_HOURS`) are refused by the domain, and `EventValidationRules` exposes them as `max` rules, instead of failing at the database or in the date arithmetic.
- The policies refuse a user identifier that is neither an integer nor a string of digits with the new `UnsupportedUserIdentifier`, instead of casting `"12ab"` to user 12.
- Provider references and raw messages are cut to their columns (255 and 65,535 bytes, `ProviderText`) on whole characters when a payment or refund is confirmed or failed, including the message of a provider error when a payment starts, so an oversize report no longer fails the webhook on strict databases. A repeated report of the same oversize reference still matches the stored one.
- A refund your provider confirmed or failed before `requestRefund()` returned (a synchronous provider or a fast webhook) no longer goes back to `pending` for good: only `requested_at` is written once the provider accepts, and only on a refund still pending and not yet marked.
- `StartDepositPaymentAction` no longer overwrites a payment your provider confirmed before throwing: the failure is recorded under a row lock, on the payment as it is now.
- `CancelBookingAction` and `ExpirePendingBookingsAction` lock the event before the booking, like closing and finishing an event, so they cannot deadlock each other. Every action locks the event, then the booking, then the payment, then the refund, and a transaction picked as a deadlock victim runs again, up to three times in all.
- `PurgePaymentRecordsAction` keeps every payment of a booking still pending or active, whatever the date, so cancelling it later still finds the payment to refund.
- `Payment::refund()` refuses a payment that has not succeeded with the new `PaymentNotRefundable`, even for a zero amount.
- `RequestUnsentRefundsAction` asks for at most 100 refunds per run, oldest first, and the documented sweep schedule adds `withoutOverlapping()`.

## [1.0.0] - 2026-11-28

First stable release.

### Added

- Events with a price, a deposit, a capacity, a location, a cancellation window and a pending expiry; drafts, publishing, closing and finishing.
- Bookings: one open booking per participant and event, activated once its deposit payment succeeded, cancellation with the refund due recorded and refunded, expiry of unpaid bookings.
- Explicit actors on every action (`UserActor`, `SystemActor`) and policies applying the same rules.
- Domain events for every transition, announced after the transaction commits.
- `event-booking:sweep` command expiring unpaid bookings, finishing events, abandoning payments no booking waits for and requesting refunds not sent yet.
- GDPR: forget a user (cancel, close, delete drafts, unlink and keep the remaining records pseudonymised) and export their data.
- Publishable configuration and migrations, replaceable models and table names, public validation rules.
- Policies and the event resources are open to extension, so a host adds its own rules and fields.
- Deposit payments through a `PaymentProvider` port the host implements, plugged in with `payment_provider`; a manual provider is the default. `StartDepositPaymentAction` stores the payment under a UUIDv7, then asks the provider, and announces `PaymentStarted` (or `PaymentFailed` when the provider is unavailable).
- The host reports a payment's outcome with `ConfirmPaymentAction` (which activates the pending booking) and `FailPaymentAction`. Repeated reports change nothing, a different provider reference throws `ConflictingProviderReference`, an unknown payment throws `PaymentNotFound`. `PaymentSucceeded` and `PaymentFailed` are announced after the commit.
- Refund on cancellation: a positive refund due is stored as a pending refund of the succeeded payment in the cancellation's transaction (new `refunds` table, `table_names.refunds`), then requested from the provider after the commit and announced with `RefundRequested` and its `RefundCause`. A provider error leaves the refund not requested without failing the cancellation; refunds never exceed their payment (`RefundExceedsPayment`). Hosts no longer refund `BookingCancelled` by hand.
- The host reports a refund's outcome with `ConfirmRefundAction` and `FailRefundAction` (with a `RefundFailureReason`), under the same rules as payments; an unknown refund throws `RefundNotFound`. `RetryRefundAction` tries a failed refund again as a new refund with a new id. `RefundSucceeded` and `RefundFailed` are announced after the commit.
- Refunds when an event closes: `CloseEventAction` stores the refund of every paid booking in the transaction that closes the event, then requests them one by one; a provider error leaves that refund for a later request without failing the closing. `EventQueries::summarizeRefundsOf()` returns the count and amount of the pending, succeeded and failed refunds of one event.
- Late payment success refunded at once: a success reported for a booking already active or cancelled is recorded as succeeded and refunded in full with the cause `payment_not_needed`, without changing the booking.
- Abandoned payments: `AbandonStalePaymentsAction` marks failed, with the new reason `PaymentFailureReason::Abandoned`, every pending payment whose booking is no longer pending, and announces `PaymentFailed`; a later success still applies and is refunded in full. `RequestUnsentRefundsAction` asks the provider again, under the same id, for every refund it has not accepted yet. The sweep runs both after expiring bookings and finishing events.
- Payment records and GDPR: forgetting a user empties the provider's raw message on their payments and refunds and keeps the failure reason; `ExportUserDataAction` includes the payments and refunds of their bookings, without provider reference or raw message; `PurgePaymentRecordsAction` deletes, for every user, a payment and its refunds once all of them settled before the date the host passes, never with a pending refund, and returns how many it deleted.

[Unreleased]: https://github.com/LucasLaurens/event_booking_package/compare/v1.1.0...HEAD
[1.1.0]: https://github.com/LucasLaurens/event_booking_package/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/LucasLaurens/event_booking_package/releases/tag/v1.0.0
