<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use LucasLaurens\EventBooking\Http\Controllers\EventController;

Route::prefix('events')
    ->name('events.')
    ->controller(EventController::class)
    ->group(function (): void {
        Route::get('/', 'all')->name('all');
        Route::post('add', 'store')->name('store');
        Route::delete('{event}', 'delete')->name('delete');
    });
//            ->group(base_path('routes/events.php'));
