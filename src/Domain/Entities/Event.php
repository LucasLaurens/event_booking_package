<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Entities;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use LucasLaurens\EventBooking\Domain\States\EventStatus;
use LucasLaurens\EventBooking\Database\Factories\EventFactory;

/**
 * todo: add address (new model or property)
 *
 * @property string $name
 * @property string $description
 * @property Carbon $scheduled_at
 * @property int $price
 * @property int $deposit
 * @property EventStatus $state
 * @property int $threshold
 * @property int $remaining
 * @property int $owner_id
 */
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    protected $attributes = [
        'state' => EventStatus::Draft->value,
    ];

    /** @var list<string> */
    protected $fillable = [
        'name',
        'description',
        'scheduled_at',
        'price',
        'deposit',
        'state',
        'threshold',
        'remaining',
        'owner_id',
    ];

    /**
     * @return BelongsTo<Model, $this>
     */
    public function owner(): BelongsTo
    {
        /** @var class-string<Model> $userModel */
        $userModel = config('event-booking.user_model');

        return $this->belongsTo($userModel, 'owner_id');
    }

    /** @return string[] */
    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'state' => EventStatus::class,
        ];
    }

    protected static function newFactory(): EventFactory
    {
        return new EventFactory();
    }
}
