<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use LucasLaurens\EventBooking\Domain\Statuses\RefundStatus;
use LucasLaurens\EventBooking\Domain\ValueObjects\RefundCause;
use LucasLaurens\EventBooking\Database\Factories\RefundFactory;

/**
 * Storage row, internal to the package.
 *
 * @internal
 *
 * @property string $id
 * @property string $payment_id
 * @property int $amount
 * @property string $currency
 * @property RefundStatus $state
 * @property string $provider
 * @property string|null $provider_reference
 * @property string $failure_reason
 * @property string $raw_message
 * @property CarbonImmutable|null $settled_at
 * @property RefundCause $cause
 * @property CarbonImmutable|null $requested_at
 * @property string $payment_reference Selected from the payment, not a column.
 * @property int $booking_id Selected from the payment, not a column.
 * @property int $event_id Selected from the booking, not a column.
 * @property int $refund_count Aggregated by the refund summary of an event, not a column.
 * @property int $amount_cents Aggregated by the refund summary of an event, not a column.
 */
final class RefundRecord extends Model
{
    /** @use HasFactory<RefundFactory> */
    use HasFactory;

    public $incrementing = false;

    protected $keyType = 'string';

    /** @var list<string> */
    protected $fillable = [];

    public function getTable(): string
    {
        $table = config('event-booking.table_names.refunds');

        return is_string($table) ? $table : parent::getTable();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'state' => RefundStatus::class,
            'cause' => RefundCause::class,
            'settled_at' => 'immutable_datetime',
            'requested_at' => 'immutable_datetime',
        ];
    }

    protected static function newFactory(): RefundFactory
    {
        return new RefundFactory();
    }
}
