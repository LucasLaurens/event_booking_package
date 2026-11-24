<?php

declare(strict_types=1);

const DOCS_DIRECTORY = __DIR__ . '/../../docs';

function readDoc(string $page): string
{
    return (string) file_get_contents(DOCS_DIRECTORY . '/' . $page);
}

/**
 * @return list<string>
 */
function listShortClassNames(string $directory): array
{
    return array_values(array_map(
        fn (string $file): string => basename($file, '.php'),
        glob(__DIR__ . '/../../src/' . $directory . '/*.php') ?: [],
    ));
}

test('every action is documented', function (): void {
    // Arrange
    $actions = array_filter(findUseCaseClasses(), fn (ReflectionClass $class): bool => str_ends_with($class->getShortName(), 'Action'));

    // Act
    $undocumented = array_filter($actions, fn (ReflectionClass $class): bool => ! str_contains(readDoc('actions.md'), $class->getName()));

    // Assert
    expect(array_map(fn (ReflectionClass $class): string => $class->getName(), $undocumented))->toBeEmpty();
});

test('every public domain event is documented', function (): void {
    // Arrange
    $events = array_diff(listShortClassNames('Domain/DomainEvents'), ['DomainEvent']);

    // Act
    $undocumented = array_filter($events, fn (string $event): bool => ! str_contains(readDoc('events.md'), $event));

    // Assert
    expect($events)->not->toBeEmpty()
        ->and(array_values($undocumented))->toBeEmpty();
});

test('every package exception is documented', function (): void {
    // Arrange
    $exceptions = listShortClassNames('Domain/Exceptions');

    // Act
    $undocumented = array_filter($exceptions, fn (string $exception): bool => ! str_contains(readDoc('actions.md'), $exception));

    // Assert
    expect($exceptions)->not->toBeEmpty()
        ->and(array_values($undocumented))->toBeEmpty();
});

test('the docs only name classes that exist', function (): void {
    // Arrange
    $pages = [__DIR__ . '/../../README.md', ...(glob(DOCS_DIRECTORY . '/*.md') ?: [])];
    $text = implode("\n", array_map(fn (string $page): string => (string) file_get_contents($page), $pages));
    // A name followed by `\{` opens a grouped import: it is a namespace, not a class.
    preg_match_all('/LucasLaurens\\\\EventBooking(?:\\\\[A-Z][A-Za-z]*)++(?!\\\\\{)/', $text, $matches);

    // Act
    $missing = array_filter(
        array_unique($matches[0]),
        fn (string $name): bool => ! class_exists($name) && ! interface_exists($name) && ! enum_exists($name),
    );

    // Assert
    expect($matches[0])->not->toBeEmpty()
        ->and(array_values($missing))->toBeEmpty();
});
