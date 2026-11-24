<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records;

use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use LucasLaurens\EventBooking\Domain\Statuses\BookingStatus;
use LucasLaurens\EventBooking\Database\Factories\{BookingFactory};

/**
 * Storage row, internal to the package: read events through EventQueries and present them from
 * the responses. A host may still extend it through `event-booking.models` to add behaviour.
 *
 * @internal
 *
 * @property int $total
 * @property int $remaining
 * @property BookingStatus $state
 * @property int $event_id
 * @property int|null $user_id
 * @property string $cancellation_reason
 * @property int $refund_due
 * @property Carbon $created_at
 * @property-read EventRecord $event
 */
class BookingRecord extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    protected $attributes = [
        'state' => BookingStatus::Pending->value,
        'cancellation_reason' => '',
        'refund_due' => 0,
    ];

    /** @var list<string> */
    protected $fillable = [];

    /**
     * @return BelongsTo<Model, $this>
     */
    public function user(): BelongsTo
    {
        /** @var class-string<Model> $userModel */
        $userModel = config('event-booking.user_model');

        return $this->belongsTo($userModel, 'user_id');
    }

    /**
     * @return BelongsTo<EventRecord, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(EventRecord::class);
    }

    public function getTable(): string
    {
        $table = config('event-booking.table_names.bookings');

        return is_string($table) ? $table : parent::getTable();
    }

    /** @return string[] */
    protected function casts(): array
    {
        return [
            'state' => BookingStatus::class,
        ];
    }

    protected static function newFactory(): BookingFactory
    {
        return new BookingFactory();
    }
}
