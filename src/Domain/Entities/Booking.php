<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Entities;

use Spatie\ModelStates\HasStates;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LucasLaurens\EventBooking\Domain\Enums\BookingStatus;
use LucasLaurens\EventBooking\Domain\States\{BookingDraftState};

/**
 * @property int $total
 * @property BookingStatus $status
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
        'status',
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
            // todo: manage state with enum: BookingStatus
            'status' => BookingStatus::class,
        ];
    }

    protected static function booted(): void
    {
        // Note: in case the booking event was not yet stored
        static::creating(function (Booking $booking): void {
            if (isset($booking->status)) {
                return;
            }

            $booking->status = BookingDraftState::status();
        });
    }
}
