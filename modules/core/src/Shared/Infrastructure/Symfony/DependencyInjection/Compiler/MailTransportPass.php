<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Compiler;

use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Shared\Infrastructure\Mail\HiveMailer;

/**
 * A transport name the mailer does not know would only fail when the first mail is sent.
 *
 * @internal
 */
final readonly class MailTransportPass implements CompilerPassInterface
{
    private const string TRANSPORTS = 'mailer.transports';

    #[\Override]
    public function process(ContainerBuilder $container): void
    {
        $transport = $container->hasParameter(HiveMailer::TRANSPORT_PARAMETER) ? $container->getParameter(HiveMailer::TRANSPORT_PARAMETER) : null;
        if (! \is_string($transport)) {
            return;
        }

        $configured = $container->hasDefinition(self::TRANSPORTS) ? $container->getDefinition(self::TRANSPORTS)->getArgument(0) : [];
        $names = \is_array($configured) ? array_map(strval(...), array_keys($configured)) : [];
        if (! \in_array($transport, $names, true)) {
            throw new InvalidConfigurationException(\sprintf(
                'yiggle_hive.mail.transport is "%s", but framework.mailer.transports has %s.',
                $transport,
                $names === [] ? 'no transports' : 'only "' . implode('", "', $names) . '"',
            ));
        }
    }
}
