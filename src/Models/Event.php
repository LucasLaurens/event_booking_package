<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Models;

use Illuminate\Database\Eloquent\Model;
use LucasLaurens\EventBooking\Enums\EventStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class Event extends Model
{
    /** @var list<string> $fillable  */
    protected $fillable = [
        'name',
        'description',
        'scheduled_at',
        'price',
        'has_deposit',
        'deposit',
        'status',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return string[] */
    protected function casts(): array
    {
        return [
            'status' => EventStatus::class,
        ];
    }
}
