<?php

declare(strict_types=1);

// ->group()
// middleware(['auth', 'verified'])

Route::middleware('api')->group(__DIR__ . '/events.php');
