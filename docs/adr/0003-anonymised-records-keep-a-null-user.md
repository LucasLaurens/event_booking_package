---
status: accepted
---

# Forgotten users' records keep a null user

When a host forgets a user (GDPR erasure), the package keeps that user's past and cancelled bookings and finished events so that event spots and amounts stay correct, but removes every link to the person: `bookings.user_id` and `events.owner_id` become `null` and free-text fields that may hold personal data are emptied. These columns are nullable because "no user any more" is a real domain state, not a missing value, the same rule that makes a payment's provider reference and settlement date, or a refund's request date, nullable (see [Storage](../storage.md)); foreign keys stay `RESTRICT` so that deleting a user without calling `ForgetUserAction` fails loudly instead of leaving orphans. The kept records are pseudonymised, not anonymous: their amounts and dates, and the payments attached to a booking, can still lead back to the person through the host's or the payment provider's records. [ADR 0004](0004-payment-records-are-kept-pseudonymised-and-purged-by-the-host.md) covers how payment records end.

## Considered Options

- **Delete the user's bookings and events**: rejected; spot counts and amounts of other participants' events would become wrong.
- **Point to a placeholder "deleted user" row**: rejected; it would make the package create rows in the host's users table.
