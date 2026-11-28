<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Domain\Statuses\{BookingStatus, EventStatus, PaymentStatus, RefundStatus};

describe('Event status transitions', function (): void {
    it('allows only the agreed event transitions', function (EventStatus $from, EventStatus $to, bool $allowed): void {
        // Act & Assert
        expect($from->canTransitionTo($to))->toBe($allowed);
    })->with([
        'draft to published' => [EventStatus::Draft, EventStatus::Published, true],
        'published to done' => [EventStatus::Published, EventStatus::Done, true],
        'published to closed' => [EventStatus::Published, EventStatus::Closed, true],
        'draft to closed' => [EventStatus::Draft, EventStatus::Closed, false],
        'draft to done' => [EventStatus::Draft, EventStatus::Done, false],
        'closed to published' => [EventStatus::Closed, EventStatus::Published, false],
        'done to published' => [EventStatus::Done, EventStatus::Published, false],
        'published to published' => [EventStatus::Published, EventStatus::Published, false],
    ]);
});

describe('Booking status transitions', function (): void {
    it('allows only the agreed booking transitions', function (BookingStatus $from, BookingStatus $to, bool $allowed): void {
        // Act & Assert
        expect($from->canTransitionTo($to))->toBe($allowed);
    })->with([
        'pending to active' => [BookingStatus::Pending, BookingStatus::Active, true],
        'active to done' => [BookingStatus::Active, BookingStatus::Done, true],
        'active to cancelled' => [BookingStatus::Active, BookingStatus::Cancelled, true],
        'pending to cancelled' => [BookingStatus::Pending, BookingStatus::Cancelled, true],
        'pending to done' => [BookingStatus::Pending, BookingStatus::Done, false],
        'done to cancelled' => [BookingStatus::Done, BookingStatus::Cancelled, false],
        'cancelled to active' => [BookingStatus::Cancelled, BookingStatus::Active, false],
    ]);
});

describe('Payment status transitions', function (): void {
    it('allows only the agreed payment transitions', function (PaymentStatus $from, PaymentStatus $to, bool $allowed): void {
        // Act & Assert
        expect($from->canTransitionTo($to))->toBe($allowed);
    })->with([
        'pending to succeeded' => [PaymentStatus::Pending, PaymentStatus::Succeeded, true],
        'pending to failed' => [PaymentStatus::Pending, PaymentStatus::Failed, true],
        'failed to succeeded' => [PaymentStatus::Failed, PaymentStatus::Succeeded, true],
        'failed to pending' => [PaymentStatus::Failed, PaymentStatus::Pending, false],
        'succeeded to failed' => [PaymentStatus::Succeeded, PaymentStatus::Failed, false],
        'succeeded to pending' => [PaymentStatus::Succeeded, PaymentStatus::Pending, false],
        'failed to failed' => [PaymentStatus::Failed, PaymentStatus::Failed, false],
    ]);

    it('makes only a succeeded payment final', function (PaymentStatus $status, bool $final): void {
        // Act & Assert
        expect($status->isFinal())->toBe($final);
    })->with([
        'pending' => [PaymentStatus::Pending, false],
        'failed' => [PaymentStatus::Failed, false],
        'succeeded' => [PaymentStatus::Succeeded, true],
    ]);
});

describe('Refund status transitions', function (): void {
    it('allows only the agreed refund transitions', function (RefundStatus $from, RefundStatus $to, bool $allowed): void {
        // Act & Assert
        expect($from->canTransitionTo($to))->toBe($allowed);
    })->with([
        'pending to succeeded' => [RefundStatus::Pending, RefundStatus::Succeeded, true],
        'pending to failed' => [RefundStatus::Pending, RefundStatus::Failed, true],
        'failed to succeeded' => [RefundStatus::Failed, RefundStatus::Succeeded, false],
        'failed to pending' => [RefundStatus::Failed, RefundStatus::Pending, false],
        'succeeded to failed' => [RefundStatus::Succeeded, RefundStatus::Failed, false],
        'pending to pending' => [RefundStatus::Pending, RefundStatus::Pending, false],
    ]);

    it('makes succeeded and failed refunds final', function (RefundStatus $status, bool $final): void {
        // Act & Assert
        expect($status->isFinal())->toBe($final);
    })->with([
        'pending' => [RefundStatus::Pending, false],
        'succeeded' => [RefundStatus::Succeeded, true],
        'failed' => [RefundStatus::Failed, true],
    ]);
});

describe('Final and open statuses', function (): void {
    it('freezes closed and done events', function (EventStatus $status, bool $final): void {
        // Act & Assert
        expect($status->isFinal())->toBe($final);
    })->with([
        'draft' => [EventStatus::Draft, false],
        'published' => [EventStatus::Published, false],
        'closed' => [EventStatus::Closed, true],
        'done' => [EventStatus::Done, true],
    ]);

    it('counts pending and active bookings as open', function (): void {
        // Act & Assert
        expect(BookingStatus::listOpen())->toBe([BookingStatus::Pending, BookingStatus::Active]);
    });
});

