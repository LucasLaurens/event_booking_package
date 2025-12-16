<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Http\Controllers;

use Throwable;
use Ramsey\Collection\Collection;
use Illuminate\Routing\Controller;
use LucasLaurens\EventBooking\Models\{Event};
use Illuminate\Http\Response as IlluminateResponse;
use LucasLaurens\EventBooking\Actions\Event\StoreAction;
use LucasLaurens\EventBooking\Dto\Event\EventStoringInput;
use LucasLaurens\EventBooking\Http\Resources\EventCollection;
use Symfony\Component\HttpFoundation\Response as ComponentResponse;

// todo: apply clean architecture
final class EventController extends Controller
{
    public function all(): EventCollection
    {
        /** @var Collection<Event> $owerEventList */
        $owerEventList =  Event::query()
            ->where('owner_id', auth()->id())
            ->paginate(10);

        return new EventCollection($owerEventList);
    }

    public function store(EventStoringInput $input): IlluminateResponse
    {
        try {
            app(StoreAction::class)->handle($input);

            return new IlluminateResponse(
                'It successfully stored the new event', // todo: translation
                ComponentResponse::HTTP_CREATED
            );
        } catch (Throwable $throwable) {
            return new IlluminateResponse(
                $throwable->getMessage(),
                ComponentResponse::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }
}
