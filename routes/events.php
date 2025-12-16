<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use LucasLaurens\EventBooking\Http\Controllers\EventController;

Route::prefix('events')
    ->name('events.')
    ->controller(EventController::class)
    ->group(function (): void {
        Route::get('all', 'all')->name('all');
        Route::post('store', 'store')->name('store');
    });
//            ->group(base_path('routes/events.php'));
