<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Http\Controllers;

use Throwable;
use Ramsey\Collection\Collection;
use Illuminate\Routing\Controller;
use LucasLaurens\EventBooking\Models\{Event};
use Illuminate\Http\Response as IlluminateResponse;
use LucasLaurens\EventBooking\Http\Resources\EventCollection;
use Symfony\Component\HttpFoundation\Response as ComponentResponse;
use LucasLaurens\EventBooking\Actions\Event\{DeleteAction, StoreAction};
use LucasLaurens\EventBooking\Dto\Event\{EventDeletingInput, EventStoringInput};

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

    public function delete(Event $event): IlluminateResponse
    {
        try {
            app(DeleteAction::class)->handle(
                new EventDeletingInput($event)
            );

            return new IlluminateResponse(
                'It successfully deleted the event', // todo: translation
                ComponentResponse::HTTP_NO_CONTENT
            );
        } catch (Throwable $throwable) {
            return new IlluminateResponse(
                $throwable->getMessage(),
                ComponentResponse::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }
}
