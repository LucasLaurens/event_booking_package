# Querying

Actions write; to read, query the Eloquent models directly.

```php
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Models\Event;

$upcoming = Event::query()->published()->orderBy('scheduled_at')->paginate();
$mine = Event::query()->ownedBy($request->user()->id)->get();
```

`LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Models\EventQueryBuilder` provides `published()` and `ownedBy(int $ownerId)`. Use the configured class if you replaced the model.

## Responses and resources

Turn a model into the same response the actions return, then present it:

```php
use LucasLaurens\EventBooking\Http\Resources\EventResource;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\EventMapper;

$response = app(EventMapper::class)->toResponse($event);

return new EventResource($response);
```

`LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\BookingMapper` does the same for bookings. `EventResource` exposes no user id.

## Validation in your forms

Actions refuse invalid data one rule at a time. For forms that report every error at once, use the public rule sets, built from the same constants as the domain:

```php
use LucasLaurens\EventBooking\Infrastructure\Validation\EventValidationRules;

public function rules(): array
{
    return EventValidationRules::buildStoreRules(); // or buildUpdateRules()
}
```
