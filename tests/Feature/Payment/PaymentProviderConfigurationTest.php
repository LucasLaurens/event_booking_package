<?php

declare(strict_types=1);

use Illuminate\Support\Str;
use LucasLaurens\EventBooking\Application\Ports\PaymentProvider;
use LucasLaurens\EventBooking\Domain\Actors\UserActor;
use LucasLaurens\EventBooking\Application\Payments\PaymentHandle;
use LucasLaurens\EventBooking\Tests\Fixtures\InMemoryPaymentProvider;
use LucasLaurens\EventBooking\Domain\Statuses\{BookingStatus, EventStatus};
use LucasLaurens\EventBooking\Application\UseCases\Payment\StartDepositPaymentAction;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{BookingRecord, EventRecord, PaymentRecord};

describe('Payment provider configuration', function (): void {
    it('starts payments through the manual provider when the host configured none', function (): void {
        // Arrange
        $event = EventRecord::factory()->create(['state' => EventStatus::Published]);
        $booking = BookingRecord::factory()->for($event, 'event')->create(['state' => BookingStatus::Pending]);

        // Act
        $response = app(StartDepositPaymentAction::class)->handle(UserActor::ofUser($booking->user_id), $booking->id);

        // Assert
        expect($response->handle->values)->toBe([])
            ->and(Str::isUuid($response->paymentId, 7))->toBeTrue()
            ->and(PaymentRecord::query()->whereKey($response->paymentId)->value('provider'))->toBe('manual');
    });

    it('resolves the provider class the host configured from the container', function (): void {
        // Arrange
        $providerName = fake()->word();
        app()->bind(InMemoryPaymentProvider::class, fn (): InMemoryPaymentProvider => new InMemoryPaymentProvider($providerName, new PaymentHandle()));
        config(['event-booking.payment_provider' => InMemoryPaymentProvider::class]);
        $event = EventRecord::factory()->create(['state' => EventStatus::Published]);
        $booking = BookingRecord::factory()->for($event, 'event')->create(['state' => BookingStatus::Pending]);

        // Act
        $response = app(StartDepositPaymentAction::class)->handle(UserActor::ofUser($booking->user_id), $booking->id);

        // Assert
        expect(PaymentRecord::query()->whereKey($response->paymentId)->value('provider'))->toBe($providerName);
    });

    it('names the setting when the configured class is no payment provider', function (): void {
        // Arrange
        config(['event-booking.payment_provider' => stdClass::class]);

        // Act & Assert
        expect(fn () => app(PaymentProvider::class))->toThrow(UnexpectedValueException::class, 'event-booking.payment_provider');
    });
});
