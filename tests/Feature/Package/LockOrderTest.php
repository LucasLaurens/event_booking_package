<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Events\QueryExecuted;
use LucasLaurens\EventBooking\Tests\Fixtures\LockMarkingSQLiteGrammar;
use LucasLaurens\EventBooking\Domain\Actors\{SystemActor, UserActor};
use LucasLaurens\EventBooking\Domain\Statuses\{BookingStatus, EventStatus};
use LucasLaurens\EventBooking\Application\UseCases\Event\{CloseEventAction, FinishEventAction};
use LucasLaurens\EventBooking\Application\UseCases\Booking\{CancelBookingAction, ExpirePendingBookingsAction};
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{BookingRecord, EventRecord, PaymentRecord};

/**
 * The table a statement reads from, once its parenthesised subqueries are left out.
 */
function findOuterTable(string $sql): string
{
    do {
        $sql = (string) preg_replace('/\([^()]*\)/', '', $sql, -1, $replaced);
    } while ($replaced > 0);

    preg_match('/ from "(\w+)"/', $sql, $match);

    return $match[1] ?? '';
}

describe('Lock order', function (): void {
    beforeEach(function (): void {
        DB::connection()->setQueryGrammar(new LockMarkingSQLiteGrammar(DB::connection()));
        $this->lockedTables = [];
        DB::listen(function (QueryExecuted $query): void {
            if (str_contains($query->sql, LockMarkingSQLiteGrammar::MARK)) {
                $this->lockedTables[] = findOuterTable($query->sql);
            }
        });
    });

    it('locks the event, then the booking, then the payment, so two actions never wait on each other', function (string $startsIn, BookingStatus $bookingStatus, Closure $act, array $expectedOrder): void {
        // Arrange
        $event = EventRecord::factory()->create([
            'state' => EventStatus::Published,
            'scheduled_at' => now()->modify($startsIn),
            'cancellation_window_hours' => 48,
            'pending_expiry_hours' => 24,
            'price' => 25_000,
            'deposit' => 5_000,
            'threshold' => 10,
            'remaining' => 9,
        ]);
        $booking = BookingRecord::factory()->for($event, 'event')->create([
            'state' => $bookingStatus,
            'total' => BookingStatus::Active === $bookingStatus ? 5_000 : 0,
            'remaining' => BookingStatus::Active === $bookingStatus ? 20_000 : 25_000,
            'created_at' => now()->subDays(2),
        ]);
        PaymentRecord::factory()->succeeded()->create(['booking_id' => $booking->id, 'amount' => 5_000]);

        // Act
        $act($booking);

        // Assert
        expect($this->lockedTables)->toBe($expectedOrder);
    })->with([
        'cancelling a booking' => ['+5 days', BookingStatus::Active, fn (BookingRecord $booking) => app(CancelBookingAction::class)->handle(UserActor::ofUser($booking->user_id), $booking->id), ['events', 'bookings', 'payments']],
        'closing an event' => ['+5 days', BookingStatus::Active, fn (BookingRecord $booking) => app(CloseEventAction::class)->handle(UserActor::ofUser($booking->event->owner_id), $booking->event_id), ['events', 'bookings', 'payments']],
        'expiring a pending booking' => ['+5 days', BookingStatus::Pending, fn () => app(ExpirePendingBookingsAction::class)->handle(new SystemActor()), ['events', 'bookings']],
        'finishing an event' => ['-2 days', BookingStatus::Active, fn (BookingRecord $booking) => app(FinishEventAction::class)->handle(new SystemActor(), $booking->event_id), ['events', 'bookings']],
    ]);
});
