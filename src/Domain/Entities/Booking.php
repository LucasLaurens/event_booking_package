<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Entities;

use Spatie\ModelStates\HasStates;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use LucasLaurens\EventBooking\Database\Factories\{BookingFactory};
use LucasLaurens\EventBooking\Domain\States\{
    Booking\BookingState
};

/**
 * @property int $total
 * @property int $remaining
 * @property BookingState $state
 * @property int $event_id
 * @property int $user_id
 * @property-read Event $event
 */
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;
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

    protected static function newFactory(): BookingFactory
    {
        return new BookingFactory();
    }
}
