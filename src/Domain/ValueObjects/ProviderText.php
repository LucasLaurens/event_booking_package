<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\ValueObjects;

/**
 * What a payment provider reports, cut to the storage columns: an oversize report must never make a
 * webhook fail on a strict database.
 */
final readonly class ProviderText
{
    /** A `string(255)` column; cutting bytes keeps at most as many characters. */
    public const REFERENCE_MAX_BYTES = 255;

    /** A `text` column, 64 KiB on MySQL. */
    public const RAW_MESSAGE_MAX_BYTES = 65_535;

    public static function cutReference(string $reference): string
    {
        return mb_strcut($reference, 0, self::REFERENCE_MAX_BYTES, 'UTF-8');
    }

    public static function cutRawMessage(string $rawMessage): string
    {
        return mb_strcut($rawMessage, 0, self::RAW_MESSAGE_MAX_BYTES, 'UTF-8');
    }
}
