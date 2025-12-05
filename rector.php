<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Set\ValueObject\{LevelSetList, SetList};
use Rector\Caching\ValueObject\Storage\FileCacheStorage;
use RectorLaravel\Set\{LaravelLevelSetList, LaravelSetList};
use Rector\CodeQuality\Rector\Class_\InlineConstructorDefaultToPropertyRector;

return static function (RectorConfig $rectorConfig): void {

    // Cache
    $rectorConfig->cacheClass(FileCacheStorage::class);
    $rectorConfig->cacheDirectory('/tmp/rector');

    // Source files
    $rectorConfig->paths([
        __DIR__ . '/app',
    ]);

    // Disable Larastan integration, which causes LARAVEL_VERSION error
    $rectorConfig->phpstanConfigs([]);

    // Bootstrap autoload only (not Laravel, avoids container dependency)
    $rectorConfig->bootstrapFiles([
        __DIR__ . '/vendor/autoload.php',
    ]);

    // Auto import names
    $rectorConfig->importNames();

    // Minimal rule example
    $rectorConfig->rules([
        InlineConstructorDefaultToPropertyRector::class,
    ]);

    // PHP rules
    $rectorConfig->sets([
        LevelSetList::UP_TO_PHP_84,
        SetList::PHP_84,
        SetList::CODE_QUALITY,
        SetList::DEAD_CODE,
        SetList::EARLY_RETURN,
        SetList::TYPE_DECLARATION,
        SetList::PRIVATIZATION,
        SetList::CODING_STYLE,
    ]);

    // Laravel rules (safe without Larastan)
    $rectorConfig->sets([
        LaravelLevelSetList::UP_TO_LARAVEL_120,
        LaravelSetList::LARAVEL_IF_HELPERS,
        LaravelSetList::LARAVEL_TYPE_DECLARATIONS,
    ]);
};
