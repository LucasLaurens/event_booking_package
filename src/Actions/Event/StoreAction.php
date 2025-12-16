<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Actions\Event;

use Throwable;
use Illuminate\Support\Facades\DB;
use LucasLaurens\EventBooking\Models\Event;
use LucasLaurens\EventBooking\Dto\ActionInput;
use LucasLaurens\EventBooking\Dto\Event\EventStoringInput;
use LucasLaurens\EventBooking\Contracts\Event\EventMustBeStorable;

final class StoreAction implements EventMustBeStorable
{
    /**
     * @param EventStoringInput $input
     * @throws Throwable
     */
    public function handle(ActionInput $input): void
    {
        DB::transaction(function () use ($input): void {
            /** @var array<string, mixed> $attributes */
            $attributes = [
                ...$input->toArray(),
                ...['owner_id' => auth()->id()]
            ];

            Event::create($attributes);
        });
    }
}
