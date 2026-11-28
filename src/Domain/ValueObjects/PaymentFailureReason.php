<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Domain\ValueObjects;

/**
 * Why a payment failed, as the host maps its provider's answer. The raw provider message is kept
 * beside it. Abandoned is the package's own decision, never the provider's.
 */
enum PaymentFailureReason: string
{
    case InsufficientFunds = 'insufficient_funds';
    case CardExpired = 'card_expired';
    case InvalidPaymentDetails = 'invalid_payment_details';
    case AuthenticationFailed = 'authentication_failed';
    case SuspectedFraud = 'suspected_fraud';
    case Declined = 'declined';
    case CanceledByPayer = 'canceled_by_payer';
    case Expired = 'expired';
    case ProviderError = 'provider_error';
    case Abandoned = 'abandoned';
    case Unknown = 'unknown';
}
