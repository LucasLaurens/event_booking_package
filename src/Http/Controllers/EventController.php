<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Http\Controllers;

use Illuminate\Routing\Controller;
use LucasLaurens\EventBooking\Models\Event;

final class EventController extends Controller
{
    public function all(): string
    {
        return 'Event list success';
        //        return Event::query()
        //            ->where('user_id', auth()->id())
        //            ->get()
        //            ->map(fn (Event $event): array => [
        //                'name' => $event->name,
        //                'scheduled_at' => $event->scheduled_at,
        //                'price' => $event->price
        //            ])
        //            ->all();
    }
}
