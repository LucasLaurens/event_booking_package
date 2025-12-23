<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LucasLaurens\EventBooking\Domain\Enums\{BookingStatus};

class Booking extends Model
{
    /** @var list<string> $fillable  */
    protected $fillable = [
        'total',
        'remaining',
        'status',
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
            'status' => BookingStatus::class,
        ];
    }
}
