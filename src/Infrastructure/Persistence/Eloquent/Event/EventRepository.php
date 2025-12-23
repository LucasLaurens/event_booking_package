<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Event;

use Throwable;
use Illuminate\Support\Facades\DB;
use LucasLaurens\EventBooking\Domain\Entities\Event;
use LucasLaurens\EventBooking\Application\UseCases\Event\{EventDeletingInput, EventStoringInput};

class EventRepository implements EventRepositoryInterface
{
    /** @throws Throwable */
    public function store(EventStoringInput $input): void
    {
        DB::transaction(function () use ($input): void {
            Event::create([
                'name' => $input->name,
                'description' => $input->description,
                'scheduled_at' => $input->scheduled_at,
                'price' => $input->price,
                'has_deposit' => $input->has_deposit,
                'deposit' => $input->deposit,
                'owner_id' => $input->owner_id,
            ]);
        });
    }

    /** @throws Throwable */
    public function delete(EventDeletingInput $input): void
    {
        DB::transaction(function () use ($input): void {
            $input->event->delete();
        });
    }
}
