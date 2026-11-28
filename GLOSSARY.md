# Event Booking

A Laravel package that lets a host application publish events and take bookings on them.

## Language

**Host application**:
The Laravel application that installs this package and owns its users, routes and authorization.
_Avoid_: Client app, consumer

**Event**:
Something scheduled at a date that people can book a place on.
_Avoid_: Session, activity

**Location**:
Where an event takes place, as free text: a postal address or an online place.
_Avoid_: Address, venue

**Owner**:
The user of the host application who created an event and sets its rules.
_Avoid_: Admin, organizer, creator, author

**Participant**:
The user who holds a booking.
_Avoid_: Attendee, booker, customer

**Booking**:
One user's reservation on one event.
_Avoid_: Reservation, registration, ticket

**Deposit**:
The part of an event's price a participant pays to confirm a booking, set by the owner; the rest is paid on site.
_Avoid_: Down payment, advance

**Cancellation window**:
The period before an event's date during which a participant who cancels is no longer refunded the deposit.
_Avoid_: Cut-off, deadline

**Refund due**:
What the host owes a participant once their booking is cancelled: everything paid, except when the participant cancels inside the cancellation window.
_Avoid_: Refund amount, credit

**Payment provider**:
The service the host application chooses to move money; the package never names one.
_Avoid_: PSP, processor

**Payment**:
Money a participant pays for a booking, from the moment it is asked for until the payment provider reports it succeeded or failed. A booking may see several payments when one fails and the participant tries again.
_Avoid_: Transaction, charge

**Refund**:
Money handed back to a participant for a cancelled booking, up to the refund due.
_Avoid_: Credit, reimbursement

**Settled**:
Said of a payment or a refund once the payment provider has reported it succeeded or failed.
_Avoid_: Completed, processed

**Abandoned payment**:
A payment still unanswered when its booking no longer waits for one; money that arrives for it later is handed back.
_Avoid_: Stale payment, expired payment

**Pseudonymised**:
Said of a record kept after its user is forgotten: no longer linked to them, yet still traceable to the person through the host's or the payment provider's own records.
_Avoid_: Anonymised

**Pending expiry**:
The delay after which a booking whose deposit is still unpaid is cancelled to free its spot.
_Avoid_: Timeout, hold

## Event states

**Draft**:
An event not yet visible to anyone but its owner.

**Published**:
An event that is visible and bookable.
_Avoid_: Active

**Closed**:
An event cancelled before its date, for any reason.
_Avoid_: Cancelled (reserved for bookings)

**Done** (event):
An event whose scheduled day has ended.

## Booking states

**Pending**:
A booking whose deposit has not been paid yet.
_Avoid_: Draft

**Active**:
A booking that entitles its user to attend the event.

**Cancelled**:
A booking that will not be honoured, for any reason.

**Done** (booking):
A booking whose event has taken place.
