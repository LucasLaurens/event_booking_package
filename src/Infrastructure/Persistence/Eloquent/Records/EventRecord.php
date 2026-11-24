<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use LucasLaurens\EventBooking\Domain\Statuses\EventStatus;
use LucasLaurens\EventBooking\Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;

/**
 * Storage row, internal to the package: read events through EventQueries and present them from
 * the responses. A host may still extend it through `event-booking.models` to add behaviour.
 *
 * @internal
 *
 * @property string $name
 * @property string $description
 * @property string $location
 * @property Carbon $scheduled_at
 * @property int $price
 * @property int $deposit
 * @property EventStatus $state
 * @property int $threshold
 * @property int $remaining
 * @property int|null $owner_id
 * @property int $cancellation_window_hours
 * @property int $pending_expiry_hours
 * @property string $closing_reason
 *
 * @method static EventQueryBuilder query()
 */
#[UseEloquentBuilder(EventQueryBuilder::class)]
class EventRecord extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    protected $attributes = [
        'state' => EventStatus::Draft->value,
        'location' => '',
        'closing_reason' => '',
    ];

    /** @var list<string> */
    protected $fillable = [
        'name',
        'description',
        'location',
        'scheduled_at',
        'price',
        'deposit',
        'threshold',
        'cancellation_window_hours',
        'pending_expiry_hours',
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

    public function getTable(): string
    {
        $table = config('event-booking.table_names.events');

        return is_string($table) ? $table : parent::getTable();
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
