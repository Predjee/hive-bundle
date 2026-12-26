<?php

declare(strict_types=1);

namespace Yiggle\Hive;

use Sulu\Bundle\AdminBundle\SuluAdminBundle;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Compiler\UniqueTaggedKeysPass;
use Yiggle\Hive\Slice\Slices;

/**
 * @api registered by the host in config/bundles.php
 */
final class YiggleHiveBundle extends AbstractBundle
{
    /**
     * The keys of the slices that are on.
     */
    public const string SLICES = 'yiggle_hive.slices';

    protected string $extensionAlias = 'yiggle_hive';

    #[\Override]
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $uniqueKeys = [];
        foreach (Slices::installed() as $slice) {
            foreach ($slice->compilerPasses() as $pass) {
                $container->addCompilerPass(...$pass);
            }
            $uniqueKeys += $slice->uniqueKeys();
        }
        $container->addCompilerPass(new UniqueTaggedKeysPass($uniqueKeys));
    }

    /**
     * Every node has an info(), so `config:dump-reference yiggle_hive` and the generated config/reference.php document it;
     * validation messages say what is allowed, Symfony prefixes them with the option path.
     */
    #[\Override]
    public function configure(DefinitionConfigurator $definition): void
    {
        $options = $definition->rootNode()
            ->validate()
            ->always(Slices::checked(...))
            ->end()
            ->info('Yiggle Hive: forms, payments, a catalogue, a shop and contacts, each switched on apart.')
            ->addDefaultsIfNotSet()
            ->children();
        foreach (Slices::installed() as $slice) {
            $slice->options($options);
        }
    }

    /**
     * @param array<string, mixed> $config
     */
    #[\Override]
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $config['enable_sulu'] = self::resolveEnableSulu($config['enable_sulu'] ?? null, $builder);
        $on = Slices::on($config);

        $builder->setParameter('yiggle_hive.config', $config);
        $builder->setParameter(self::SLICES, array_keys($on));
        foreach (array_keys(Slices::installed()) as $key) {
            $builder->setParameter('yiggle_hive.' . $key . '.enabled', isset($on[$key]));
        }
        foreach ($on as $slice) {
            foreach ($slice->contexts() as $context) {
                $container->import('../config/services/' . $context . '.php');
            }
        }
    }

    /**
     * For a slice that is off as well: its tables stay, so switching it does not make schema tools drop them.
     */
    #[\Override]
    public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $directory = \dirname(__DIR__) . '/config/prepend/';
        $container->import($directory . 'doctrine_migrations.php');
        foreach (Slices::installed() as $slice) {
            foreach (array_filter($slice->contexts(), static fn (string $context): bool => is_file($directory . $context . '.php')) as $context) {
                $container->import($directory . $context . '.php');
            }
        }
    }

    #[\Override]
    public function getPath(): string
    {
        return \dirname(__DIR__);
    }

    /**
     * The admin handlers listen on sulu_message_bus, which only exists in a Sulu host.
     */
    private static function resolveEnableSulu(mixed $configured, ContainerBuilder $builder): bool
    {
        $bundles = $builder->getParameter('kernel.bundles');
        $suluRegistered = \is_array($bundles) && \in_array(SuluAdminBundle::class, $bundles, true);

        if ($configured === true && ! $suluRegistered) {
            throw new InvalidConfigurationException(\sprintf('"yiggle_hive.enable_sulu" is true but %s is not registered in config/bundles.php. Register it, or remove the option to detect Sulu automatically.', SuluAdminBundle::class));
        }

        return \is_bool($configured) ? $configured : $suluRegistered;
    }
}
