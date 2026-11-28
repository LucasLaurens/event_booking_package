<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Http\Validation;

use LucasLaurens\EventBooking\Domain\ValueObjects\{Capacity, EventDetails, Money};

/**
 * Laravel rules for the host's FormRequests, built from the domain constants so a form reports every
 * error at once while accepting exactly what the domain accepts.
 */
final class EventValidationRules
{
    /**
     * @return array<string, list<string>>
     */
    public static function buildStoreRules(): array
    {
        return [
            ...self::buildSharedRules(),
            'cancellation_window_hours' => ['nullable', 'integer', 'min:' . EventDetails::MIN_CANCELLATION_WINDOW_HOURS, 'max:' . EventDetails::MAX_CANCELLATION_WINDOW_HOURS],
            'pending_expiry_hours' => ['nullable', 'integer', 'min:' . EventDetails::MIN_PENDING_EXPIRY_HOURS, 'max:' . EventDetails::MAX_PENDING_EXPIRY_HOURS],
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    public static function buildUpdateRules(): array
    {
        return [
            ...self::buildSharedRules(),
            'cancellation_window_hours' => ['required', 'integer', 'min:' . EventDetails::MIN_CANCELLATION_WINDOW_HOURS, 'max:' . EventDetails::MAX_CANCELLATION_WINDOW_HOURS],
            'pending_expiry_hours' => ['required', 'integer', 'min:' . EventDetails::MIN_PENDING_EXPIRY_HOURS, 'max:' . EventDetails::MAX_PENDING_EXPIRY_HOURS],
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    private static function buildSharedRules(): array
    {
        return [
            'name' => ['required', 'string', 'min:' . EventDetails::NAME_MIN_LENGTH, 'max:' . EventDetails::NAME_MAX_LENGTH],
            'description' => ['nullable', 'string', 'max:' . EventDetails::TEXT_MAX_LENGTH],
            'location' => ['nullable', 'string', 'max:' . EventDetails::TEXT_MAX_LENGTH],
            'scheduled_at' => ['required', 'date', 'after:now'],
            'price' => ['required', 'integer', 'min:' . Money::MIN_CENTS, 'max:' . Money::MAX_CENTS],
            'deposit' => ['required', 'integer', 'min:' . Money::MIN_CENTS, 'max:' . Money::MAX_CENTS, 'lte:price'],
            'capacity' => ['required', 'integer', 'min:' . Capacity::MIN_SPOTS, 'max:' . Capacity::MAX_SPOTS],
        ];
    }
}
