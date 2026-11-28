<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records;

use Illuminate\Database\Eloquent\Model;
use LucasLaurens\EventBooking\Domain\Statuses\PaymentStatus;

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
 */
final class PaymentRecord extends Model
{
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
        ];
    }
}
