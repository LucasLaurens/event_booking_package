<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Tests\Fixtures\User;
use LucasLaurens\EventBooking\Domain\Actors\SystemActor;
use LucasLaurens\EventBooking\Infrastructure\Persistence\Eloquent\Records\{BookingRecord, EventRecord, PaymentRecord, RefundRecord};
use LucasLaurens\EventBooking\Application\UseCases\Gdpr\ExportUserDataAction;
use LucasLaurens\EventBooking\Application\UseCases\Gdpr\UserDataExport;
use LucasLaurens\EventBooking\Domain\Statuses\{PaymentStatus, RefundStatus};

describe('Export user data', function (): void {
    it('returns the bookings and the events of the user, nothing of anyone else', function (): void {
        // Arrange
        $user = User::factory()->create();
        $ownedEvents = EventRecord::factory()->count(2)->for($user, 'owner')->create();
        $bookings = BookingRecord::factory()->count(3)->for($user, 'user')->create();
        EventRecord::factory()->create();
        BookingRecord::factory()->create();

        // Act
        $export = app(ExportUserDataAction::class)->handle(new SystemActor(), $user->id);

        // Assert
        expect($export)->toBeInstanceOf(UserDataExport::class)
            ->and(array_map(fn ($event): int => $event->id, $export->ownedEvents))->toEqualCanonicalizing($ownedEvents->pluck('id')->all())
            ->and(array_map(fn ($booking): int => $booking->id, $export->bookings))->toEqualCanonicalizing($bookings->pluck('id')->all());
    });

    it('includes the payments and refunds of their bookings, without provider reference or raw message', function (): void {
        // Arrange
        $user = User::factory()->create();
        $booking = BookingRecord::factory()->for($user, 'user')->create();
        $failed = PaymentRecord::factory()->failed()->create(['booking_id' => $booking->id]);
        $paid = PaymentRecord::factory()->succeeded()->create(['booking_id' => $booking->id]);
        $refund = RefundRecord::factory()->succeeded()->create(['payment_id' => $paid->id]);
        RefundRecord::factory()->create();

        // Act
        $export = app(ExportUserDataAction::class)->handle(new SystemActor(), $user->id);

        // Assert
        $payments = collect($export->payments)->keyBy('id');
        expect($payments->keys()->all())->toEqualCanonicalizing([$failed->id, $paid->id])
            ->and($payments[$paid->id])->toMatchArray([
                'bookingId' => $booking->id,
                'amount' => $paid->amount,
                'currency' => $paid->currency,
                'status' => PaymentStatus::Succeeded,
                'provider' => $paid->provider,
            ])
            ->and($payments[$paid->id]->settledAt?->getTimestamp())->toBe($paid->settled_at?->getTimestamp())
            ->and($export->refunds)->toHaveCount(1)
            ->and($export->refunds[0])->toMatchArray([
                'id' => $refund->id,
                'paymentId' => $paid->id,
                'amount' => $refund->amount,
                'currency' => $refund->currency,
                'status' => RefundStatus::Succeeded,
                'provider' => $refund->provider,
            ])
            ->and($export->refunds[0]->requestedAt?->getTimestamp())->toBe($refund->requested_at?->getTimestamp())
            ->and($export->refunds[0]->settledAt?->getTimestamp())->toBe($refund->settled_at?->getTimestamp())
            ->and(get_object_vars($payments[$failed->id]))->not->toHaveKeys(['providerReference', 'rawMessage'])
            ->and(get_object_vars($export->refunds[0]))->not->toHaveKeys(['providerReference', 'rawMessage']);
    });
});
