<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use LucasLaurens\EventBooking\Domain\Statuses\PaymentStatus;
use LucasLaurens\EventBooking\Database\Factories\PaymentFactory;

/**
 * Storage row, internal to the package.
 *
 * @internal
 *
 * @property string $id
 * @property int $booking_id
 * @property int $amount
 * @property string $currency
 * @property PaymentStatus $state
 * @property string $provider
 * @property string|null $provider_reference
 * @property string $failure_reason
 * @property string $raw_message
 * @property CarbonImmutable|null $settled_at
 * @property int $event_id Selected from the booking, not a column.
 */
final class PaymentRecord extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    public $incrementing = false;

    protected $keyType = 'string';

    /** @var list<string> */
    protected $fillable = [];

    public function getTable(): string
    {
        $table = config('event-booking.table_names.payments');

        return is_string($table) ? $table : parent::getTable();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'state' => PaymentStatus::class,
            'settled_at' => 'immutable_datetime',
        ];
    }

    protected static function newFactory(): PaymentFactory
    {
        return new PaymentFactory();
    }
}
