<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\ValueObjects;

/**
 * Why a refund failed, as the host maps its provider's answer. The raw provider message is kept
 * beside it.
 */
enum RefundFailureReason: string
{
    case MerchantBalanceInsufficient = 'merchant_balance_insufficient';
    case DestinationUnavailable = 'destination_unavailable';
    case Declined = 'declined';
    case Disputed = 'disputed';
    case RefundWindowExpired = 'refund_window_expired';
    case ProviderError = 'provider_error';
    case Unknown = 'unknown';
}
