<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\PHPStan;

use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ExtendedMethodReflection;
use PHPStan\Rules\RestrictedUsage\RestrictedMethodUsageExtension;
use PHPStan\Rules\RestrictedUsage\RestrictedUsage;

/**
 * A slice calls only what another slice promises: `@api` types, and of those no method marked `@internal`. So each can be
 * a package of its own.
 */
final class SliceBoundary implements RestrictedMethodUsageExtension
{
    #[\Override]
    public function isRestrictedMethodUsage(ExtendedMethodReflection $methodReflection, Scope $scope): ?RestrictedUsage
    {
        $class = $methodReflection->getDeclaringClass();
        $from = Slices::of($scope->getNamespace() ?? '');
        $to = Slices::of($class->getName());
        if ($from === null || $to === null || $from === $to) {
            return null;
        }
        if (! self::isInternal($class, $methodReflection)) {
            return null;
        }

        return RestrictedUsage::create(
            \sprintf('%s uses %s::%s(), which is internal to %s.', $from, $class->getName(), $methodReflection->getName(), $to),
            'yiggle.sliceBoundary',
            'Use an @api type, or give the other slice a port.',
        );
    }

    private static function isInternal(ClassReflection $class, ExtendedMethodReflection $method): bool
    {
        return ! str_contains((string) $class->getNativeReflection()->getDocComment(), '@api')
            || str_contains((string) $method->getDocComment(), '@internal');
    }
}
