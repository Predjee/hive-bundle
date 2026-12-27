<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Compiler;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormInterface;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminListInterface;

/**
 * The service locator would keep one of them silently. Runs after decoration, so a replacing decorator is checked
 * instead.
 *
 * @internal
 */
final readonly class AdminMetadataKeysPass implements CompilerPassInterface
{
    private const array INTERFACES = [
        AdminListInterface::class => AdminListInterface::class,
        AdminFormInterface::class => AdminFormInterface::class,
    ];

    #[\Override]
    public function process(ContainerBuilder $container): void
    {
        foreach (self::INTERFACES as $tag => $interface) {
            $owners = [];
            foreach (self::taggedClasses($container, $tag, $interface) as $serviceId => $class) {
                $key = $class::key();
                if (isset($owners[$key])) {
                    throw new InvalidArgumentException(\sprintf('Services "%s" and "%s" both use the key "%s".', $owners[$key], $serviceId, $key));
                }
                $owners[$key] = $serviceId;
            }
        }
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $interface
     *
     * @return iterable<string, class-string<T>> by service id
     *
     * @throws InvalidArgumentException for a tagged service that does not implement the interface
     */
    private static function taggedClasses(ContainerBuilder $container, string $tag, string $interface): iterable
    {
        foreach (array_keys($container->findTaggedServiceIds($tag)) as $serviceId) {
            $definition = $container->getDefinition($serviceId);
            if ($definition->isAbstract()) {
                continue;
            }
            $class = $container->getParameterBag()->resolveValue($definition->getClass() ?? $serviceId);
            if (! \is_string($class) || ! is_subclass_of($class, $interface)) {
                throw new InvalidArgumentException(\sprintf('Service "%s" is tagged "%s" but does not implement %s.', $serviceId, $tag, $interface));
            }

            yield $serviceId => $class;
        }
    }
}
