<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Domain\ValueObjects\ProviderText;
use LucasLaurens\EventBooking\Application\Ports\PaymentProvider;
use LucasLaurens\EventBooking\Tests\Fixtures\UnavailablePaymentProvider;
use LucasLaurens\EventBooking\Domain\Exceptions\PaymentProviderUnavailable;
use LucasLaurens\EventBooking\Domain\Statuses\{BookingStatus, EventStatus};
use LucasLaurens\EventBooking\Application\UseCases\Payment\StartDepositPaymentAction;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{BookingRecord, EventRecord, PaymentRecord};

describe('Provider error message', function (): void {
    it('stores the message of an unavailable provider cut to its column', function (): void {
        // Arrange
        app()->instance(PaymentProvider::class, new UnavailablePaymentProvider(fake()->word(), buildOversizeRawMessage()));
        $event = EventRecord::factory()->create(['state' => EventStatus::Published]);
        $booking = BookingRecord::factory()->for($event, 'event')->create(['state' => BookingStatus::Pending]);

        // Act
        $attempt = fn () => app(StartDepositPaymentAction::class)->handle(UserActor::ofUser($booking->user_id), $booking->id);

        // Assert
        expect($attempt)->toThrow(PaymentProviderUnavailable::class)
            ->and(strlen((string) PaymentRecord::query()->where('booking_id', $booking->id)->value('raw_message')))
            ->toBeLessThanOrEqual(ProviderText::RAW_MESSAGE_MAX_BYTES);
    });
});
