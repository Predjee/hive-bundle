<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Compiler;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Shared\Application\Check\SetupCheckParameters;

/**
 * Mailer DSNs keep their env placeholders unresolved until runtime.
 *
 * @internal
 */
final readonly class SetupCheckFactsPass implements CompilerPassInterface
{
    #[\Override]
    public function process(ContainerBuilder $container): void
    {
        $container->setParameter(SetupCheckParameters::MESSENGER_ROUTING, $this->firstArgument($container, 'messenger.senders_locator'));
        $container->setParameter(SetupCheckParameters::MESSENGER_TRANSPORTS, self::transports($container));
        $container->setParameter(SetupCheckParameters::MAILER_DSNS, $this->firstArgument($container, 'mailer.transports'));
    }

    /**
     * @return list<string>
     */
    private static function transports(ContainerBuilder $container): array
    {
        $names = [];
        foreach ($container->findTaggedServiceIds('messenger.receiver') as $tags) {
            foreach ($tags as $attributes) {
                $names[] = (string) ($attributes['alias'] ?? '');
            }
        }

        return array_values(array_unique(array_filter($names, static fn (string $name): bool => $name !== '')));
    }

    /**
     * @return array<mixed>
     */
    private function firstArgument(ContainerBuilder $container, string $id): array
    {
        if (! $container->hasDefinition($id)) {
            return [];
        }

        $arguments = $container->getDefinition($id)->getArguments();
        $first = $arguments[0] ?? [];

        return \is_array($first) ? $first : [];
    }
}
