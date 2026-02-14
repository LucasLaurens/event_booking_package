<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature');

foreach (glob(__DIR__.'/Datasets/**/*.php') as $dataset) {
    require $dataset;
}
