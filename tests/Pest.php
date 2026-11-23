<?php

declare(strict_types=1);

use LucasLaurens\EventBooking\Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature');

/**
 * @return list<ReflectionClass<object>>
 */
function findUseCaseClasses(): array
{
    $sourceRoot = (string) realpath(__DIR__ . '/../src');
    $files = glob($sourceRoot . '/Application/UseCases/{*,*/*}/*.php', GLOB_BRACE) ?: [];

    return array_values(array_map(
        fn (string $file): ReflectionClass => new ReflectionClass(
            'LucasLaurens\\EventBooking\\' . str_replace(['/', '.php'], ['\\', ''], substr($file, strlen($sourceRoot) + 1)),
        ),
        $files,
    ));
}
