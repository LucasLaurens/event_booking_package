<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Actions\Event;

use Throwable;
use Illuminate\Support\Facades\DB;
use LucasLaurens\EventBooking\Dto\ActionInput;
use LucasLaurens\EventBooking\Dto\Event\EventDeletingInput;
use LucasLaurens\EventBooking\Contracts\Event\EventMustBeDeletable;

final class DeleteAction implements EventMustBeDeletable
{
    /**
     * @param EventDeletingInput $input
     * @throws Throwable
     */
    public function handle(ActionInput $input): void
    {
        DB::transaction(function () use ($input): void {
            $input->event->delete();
        });
    }
}
