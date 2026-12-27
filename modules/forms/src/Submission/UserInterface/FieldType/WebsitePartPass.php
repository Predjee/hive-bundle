<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\FieldType;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Form\Domain\FieldType\AsFieldType;

/**
 * So the build fails instead of the first visitor.
 *
 * @internal
 */
final readonly class WebsitePartPass implements CompilerPassInterface
{
    #[\Override]
    public function process(ContainerBuilder $container): void
    {
        $rendered = [];
        foreach (self::keys($container, WebsiteFieldTypeInterface::TAG) as [, $key]) {
            $rendered[$key] = true;
        }
        foreach (self::keys($container, AsFieldType::TAG) as [$id, $key]) {
            if (! isset($rendered[$key])) {
                throw new \LogicException(\sprintf('Field type "%s" (%s) does not implement %s, so the website cannot render it.', $key, $id, WebsiteFieldTypeInterface::class));
            }
        }
    }

    /**
     * @return list<array{string, string}> service id and the key of each of its tags; "?" for a tag without one
     */
    private static function keys(ContainerBuilder $container, string $tag): array
    {
        $keys = [];
        foreach ($container->findTaggedServiceIds($tag) as $id => $tags) {
            foreach ($tags as $attributes) {
                $keys[] = [$id, \is_string($attributes['key'] ?? null) ? $attributes['key'] : '?'];
            }
        }

        return $keys;
    }
}
