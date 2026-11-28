<?php

declare(strict_types=1);

namespace LucasLaurens\EventBooking\Tests\Fixtures;

use Illuminate\Support\Facades\DB;
use LucasLaurens\EventBooking\Application\Ports\PaymentProvider;
use LucasLaurens\EventBooking\Application\Payments\{PaymentHandle, PaymentRequest, RefundRequest};

/**
 * A provider that accepts every request and remembers it, with the database transaction depth
 * at the moment it was called, so a test can tell whether the package committed first.
 */
final class InMemoryPaymentProvider implements PaymentProvider
{
    /** @var list<PaymentRequest> */
    public array $paymentRequests = [];

    /** @var list<int> */
    public array $transactionLevelsAtStart = [];

    /** @var list<RefundRequest> */
    public array $refundRequests = [];

    /** @var list<int> */
    public array $transactionLevelsAtRefund = [];

    public function __construct(
        private readonly string $name,
        private readonly PaymentHandle $handle,
    ) {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function startPayment(PaymentRequest $request): PaymentHandle
    {
        $this->paymentRequests[] = $request;
        $this->transactionLevelsAtStart[] = DB::transactionLevel();

        return $this->handle;
    }

    public function requestRefund(RefundRequest $request): void
    {
        $this->refundRequests[] = $request;
        $this->transactionLevelsAtRefund[] = DB::transactionLevel();
    }
}
