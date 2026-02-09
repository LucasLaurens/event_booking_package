<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Entities;

use Exception;
use Spatie\ModelStates\HasStates;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LucasLaurens\EventBooking\Domain\States\{
    Booking\BookingState,
    Event\EventPublishedState};

/**
 * @property int $total
 * @property BookingState $state
 * @property int $event_id
 * @property int $user_id
 */
class Booking extends Model
{
    use HasStates;

    /** @var list<string> */
    protected $fillable = [
        'total',
        'remaining',
        'state',
        'event_id',
        'user_id',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /** @return string[] */
    protected function casts(): array
    {
        return [
            'state' => BookingState::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Booking $booking): void {
            $booking->loadMissing('event');

            throw_if(
                !$booking->event || ! $booking->event->state->equals(EventPublishedState::class),
                new Exception('Event unavailable for booking')
            );
        });
    }
}
