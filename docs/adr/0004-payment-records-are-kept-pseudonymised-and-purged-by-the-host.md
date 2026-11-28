---
status: accepted
---

# Payment records are kept pseudonymised and purged by the host

When a host forgets a user, the package keeps that user's payments and refunds (amounts, currency, dates, provider and provider reference), because accounting and tax law require them for years (ten under the French Commercial Code, article L123-22; six under the Book of Tax Procedures, article L102 B), which the GDPR allows under articles 6(1)(c) and 17(3)(b). These rows carry no user id, since the link goes through the booking that [ADR 0003](0003-anonymised-records-keep-a-null-user.md) unlinks, and the provider's raw message is emptied on forgetting; they stay pseudonymised, not anonymous, because the provider reference and the payment id sent to the provider as metadata still lead back to the payer. Storage limitation (GDPR article 5(1)(e)) therefore needs an end: `PurgePaymentRecordsAction` deletes a payment with its refunds once all of them are settled before a date the host passes. The package holds no retention period, because the period depends on the host's jurisdiction and activity.

## Considered Options

- **Delete payments when the user is forgotten**: rejected; it breaks the legal retention duty.
- **A retention period in the package configuration**: rejected; that duty is the host's and varies by country.
- **Anonymise the rows instead of deleting them**: rejected for now; it would mean replacing primary keys and provider references, leaving rows that tell nothing the booking does not already summarise.

## Consequences

- The purge applies to every user, forgotten or not, and never touches a payment that still has a pending refund.
- Bookings are not purged: a forgotten user's booking stays pseudonymised while its payments exist, and the host's own records (invoices, logs) may still identify the person.
