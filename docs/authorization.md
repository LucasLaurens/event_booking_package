# Authorization

## Actors

Every action receives who performs it, explicitly: never read from the session, so actions behave the same in a controller, a queued job or a command.

- `UserActor::ofUser($id)`: one of your users. Owner and participant ids always come from it, never from an input.
- `new SystemActor()`: your application itself, for scheduled work and the outcome of payments.

The type of the first parameter already encodes part of the rights: only a `SystemActor` can confirm or fail a payment, so an end user cannot declare money was received.

## Rights

| Action | Allowed |
|---|---|
| create an event | any user, who becomes its owner; restricting who may create is up to your application |
| update, publish, close an event | its owner |
| book | anyone but the owner |
| cancel a booking | its participant (subject to the cancellation window) or the event owner |
| start a deposit payment | the booking's participant |
| confirm or fail a payment | your application (`SystemActor`), once your payment provider reported the outcome |
| finish an event | the system or the owner |
| see a draft | its owner |

A refusal raises `NotEventOwner`, `OwnerCannotBook`, `NotBookingParty` or `NotBookingParticipant`.

The policies read the user id from `getAuthIdentifier()`: an integer, or a string of digits. Any other identifier (a UUID, `"12ab"`) raises `UnsupportedUserIdentifier` rather than being cast to another user's id.

## Policies

The package registers `LucasLaurens\EventBooking\Infrastructure\Authorization\EventPolicy` (`view`, `update`, `publish`, `close`, `book`) and `LucasLaurens\EventBooking\Infrastructure\Authorization\BookingPolicy` (`cancel`) for the responses the actions and queries return. They load the event and apply **the very rules the actions enforce**, so your interface can ask before acting:

```blade
@can('book', $event)
    <button>Book</button>
@endcan
```

`book` only answers who may book; whether the event still has spots or has started is reported by the action itself.

### Adding your own rules

Both policies are open to extension. Extend one, call the parent to keep the package rules, and register your class after the package booted, for example in your `AppServiceProvider::boot()`:

```php
use Illuminate\Contracts\Auth\Authenticatable;
use LucasLaurens\EventBooking\Application\UseCases\Event\EventResponse;
use LucasLaurens\EventBooking\Infrastructure\Authorization\EventPolicy;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\EventRecord;

final class AppEventPolicy extends EventPolicy
{
    public function publish(Authenticatable $user, EventRecord|EventResponse $event): bool
    {
        return '' !== $event->location && parent::publish($user, $event);
    }
}

Gate::policy(EventResponse::class, AppEventPolicy::class);
Gate::policy(config('event-booking.models.event'), AppEventPolicy::class);
```

A policy is a gate for your interface: the actions keep enforcing the package rules whatever it answers.
