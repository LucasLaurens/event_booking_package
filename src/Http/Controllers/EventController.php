<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Http\Controllers;

use Ramsey\Collection\Collection;
use Illuminate\Routing\Controller;
use LucasLaurens\EventBooking\Models\{Event};
use LucasLaurens\EventBooking\Http\Resources\EventCollection;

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
}
