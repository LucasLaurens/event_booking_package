# Querying

Actions write; to read, use `LucasLaurens\EventBooking\Application\Queries\EventQueries`. It returns the same `EventResponse` the actions return, so a host never handles the storage records.

```php
use LucasLaurens\EventBooking\Application\Queries\EventQueries;

$page = app(EventQueries::class)->paginatePublished(page: 1, perPage: 20);
// $page->events (list of EventResponse, soonest first), $page->total, $page->page, $page->perPage

$mine = app(EventQueries::class)->listOwnedBy($request->user()->id);
```

`LucasLaurens\EventBooking\Application\Queries\EventPage` carries one page.

## Refunds of an event

```php
$refunds = app(EventQueries::class)->summarizeRefundsOf($eventId);
// $refunds->pending, $refunds->succeeded, $refunds->failed: each a count and an amountCents
```

`LucasLaurens\EventBooking\Application\Queries\EventRefunds` holds one `LucasLaurens\EventBooking\Application\Queries\RefundTally` per status, zero when the event has none. It is one grouped query over the refunds of the event, linear in their number. Check that the reader owns the event first: the query does not.

## Presenting

```php
use LucasLaurens\EventBooking\Http\Resources\EventResource;

return new EventResource($response);
```

`LucasLaurens\EventBooking\Http\Resources\EventResource` exposes no user id.

`EventResource` and `LucasLaurens\EventBooking\Http\Resources\EventCollection` are open to extension: extend `EventResource` to add or drop fields, calling `parent::toArray($request)` to keep the package ones.

## Validation in your forms

Actions refuse invalid data one rule at a time. For forms that report every error at once, use the public rule sets, built from the same constants as the domain:

```php
use LucasLaurens\EventBooking\Http\Validation\EventValidationRules;

public function rules(): array
{
    return EventValidationRules::buildStoreRules(); // or buildUpdateRules()
}
```
