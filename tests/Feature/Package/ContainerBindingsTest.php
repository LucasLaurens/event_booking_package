<?php

declare(strict_types=1);

describe('Container bindings', function (): void {
    it('lets a host inject every action through its interface', function (): void {
        // Arrange
        $actionInterfaces = array_filter(findUseCaseClasses(), fn (ReflectionClass $class): bool => $class->isInterface());

        // Act
        $unresolvable = array_filter($actionInterfaces, function (ReflectionClass $interface): bool {
            try {
                app($interface->getName());

                return false;
            } catch (Throwable) {
                return true;
            }
        });

        // Assert
        expect($actionInterfaces)->not->toBeEmpty()
            ->and(array_map(fn (ReflectionClass $interface): string => $interface->getName(), $unresolvable))->toBeEmpty();
    });
});
