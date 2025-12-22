<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use LucasLaurens\EventBooking\Enums\EventStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LucasLaurens\EventBooking\Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Factories\{Factory, HasFactory};

/**
 * todo: add address (new model or property)
 * @property string $name
 * @property string $description
 * @property Carbon $scheduled_at
 * @property int $price
 * @property int $has_deposit - todo: transform to bool
 * @property int $deposit
 * @property EventStatus $status
 * @property int $owner_id
 */
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    /** @var list<string> $fillable  */
    protected $fillable = [
        'name',
        'description',
        'scheduled_at',
        'price',
        // todo: transform to bool
        'has_deposit',
        'deposit',
        'status',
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
            'status' => EventStatus::class,
            'scheduled_at' => 'datetime',
        ];
    }

    protected static function newFactory(): Factory
    {
        return new EventFactory();
    }
}
