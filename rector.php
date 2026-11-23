<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Caching\ValueObject\Storage\FileCacheStorage;
use RectorLaravel\Set\{LaravelLevelSetList, LaravelSetList};

// Rector must target the lowest supported versions, never the latest: newer syntax would
// break hosts still on the floor. withPhpSets() reads the floor from composer.json.
return RectorConfig::configure()
    ->withCache(cacheDirectory: '/tmp/rector', cacheClass: FileCacheStorage::class)
    ->withPaths([__DIR__ . '/src'])
    ->withPHPStanConfigs([])
    ->withBootstrapFiles([__DIR__ . '/vendor/autoload.php'])
    ->withImportNames()
    ->withPhpSets()
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        codingStyle: true,
        typeDeclarations: true,
        privatization: true,
        earlyReturn: true,
    )
    ->withSets([
        LaravelLevelSetList::UP_TO_LARAVEL_120,
        LaravelSetList::LARAVEL_IF_HELPERS,
        LaravelSetList::LARAVEL_TYPE_DECLARATIONS,
    ]);
