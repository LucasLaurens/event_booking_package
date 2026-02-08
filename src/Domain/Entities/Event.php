<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\Entities;

use Carbon\Carbon;
use Spatie\ModelStates\HasStates;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use LucasLaurens\EventBooking\Domain\States\Event\EventState;
use LucasLaurens\EventBooking\Database\Factories\EventFactory;

/**
 * todo: add address (new model or property)
 *
 * @property string $name
 * @property string $description
 * @property Carbon $scheduled_at
 * @property int $price
 * @property int $has_deposit - todo: transform to bool
 * @property int $deposit
 * @property EventState $state
 * @property int $threshold
 * @property int $remaining
 * @property int $owner_id
 */
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;
    use HasStates;

    /** @var list<string> */
    protected $fillable = [
        'name',
        'description',
        'scheduled_at',
        'price',
        // todo: transform to bool
        'has_deposit',
        'deposit',
        'state',
        'threshold',
        'remaining',
        'owner_id',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** @return string[] */
    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'state' => EventState::class,
        ];
    }

    protected static function newFactory(): EventFactory
    {
        return new EventFactory();
    }
}
