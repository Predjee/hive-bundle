<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Compiler;

use Symfony\Component\DependencyInjection\Argument\BoundArgument;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\Mailer\MailerInterface;
use Yiggle\Hive\Shared\Infrastructure\Mail\HiveMailer;

/**
 * Every class of the bundle that asks for a mailer gets the bundle's own, so no slice has to remember it.
 *
 * @internal
 */
final readonly class OwnMailerPass implements CompilerPassInterface
{
    private const string OURS = 'Yiggle\\Hive\\';

    #[\Override]
    public function process(ContainerBuilder $container): void
    {
        foreach ($container->getDefinitions() as $id => $definition) {
            if ($id !== HiveMailer::class && $definition->isAutowired() && str_starts_with($definition->getClass() ?? $id, self::OURS)) {
                $definition->setBindings([
                    ...$definition->getBindings(),
                    MailerInterface::class => new BoundArgument(new Reference(HiveMailer::class), false),
                ]);
            }
        }
    }
}
