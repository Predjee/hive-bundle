<?php

declare(strict_types=1);

namespace Yiggle\Hive\Slice;

use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Compiler\AdminMetadataKeysPass;
use Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Compiler\MailTransportPass;
use Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Compiler\OwnMailerPass;
use Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Compiler\RegisterIntlExtensionPass;
use Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Compiler\SetupCheckFactsPass;

/**
 * What every other slice builds on, and what a site always has.
 *
 * @internal
 */
final class CoreSlice extends Slice
{
    #[\Override]
    public static function key(): string
    {
        return 'core';
    }

    #[\Override]
    public static function place(): int
    {
        return 10;
    }

    #[\Override]
    public function contexts(): array
    {
        return ['shared', 'processing'];
    }

    #[\Override]
    public function isOn(array $config): bool
    {
        return true;
    }

    #[\Override]
    public function compilerPasses(): iterable
    {
        // After autoconfiguration and before Twig collects its extension services.
        yield [new RegisterIntlExtensionPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, 5];
        yield [new SetupCheckFactsPass()];
        yield [new MailTransportPass()];
        yield [new OwnMailerPass()];
        yield [new AdminMetadataKeysPass(), PassConfig::TYPE_BEFORE_REMOVING];
    }
}
