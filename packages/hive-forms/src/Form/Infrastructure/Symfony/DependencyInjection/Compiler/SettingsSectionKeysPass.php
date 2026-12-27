<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Infrastructure\Symfony\DependencyInjection\Compiler;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSectionInterface;

/**
 * Runs after decoration, so a replacing decorator is checked instead of the section it replaces.
 *
 * @internal
 */
final readonly class SettingsSectionKeysPass implements CompilerPassInterface
{
    #[\Override]
    public function process(ContainerBuilder $container): void
    {
        $keys = [];
        $payloadKeys = [];
        foreach (self::taggedClasses($container, FormSettingsSectionInterface::class, FormSettingsSectionInterface::class) as $serviceId => $class) {
            self::claim($keys, $class::key(), $serviceId, 'Settings sections "%s" and "%s" both use the key "%s".');
            foreach ($class::payloadKeys() as $payloadKey) {
                self::claim($payloadKeys, $payloadKey, $serviceId, 'Settings sections "%s" and "%s" both claim the payload key "%s".');
            }
        }
    }

    /**
     * @param array<string, string> $owners service id by key
     */
    private static function claim(array &$owners, string $key, string $serviceId, string $conflict): void
    {
        if (isset($owners[$key])) {
            throw new InvalidArgumentException(\sprintf($conflict, $owners[$key], $serviceId, $key));
        }
        $owners[$key] = $serviceId;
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
