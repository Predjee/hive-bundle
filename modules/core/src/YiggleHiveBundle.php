<?php

declare(strict_types=1);

namespace Yiggle\Hive;

use Sulu\Bundle\AdminBundle\SuluAdminBundle;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\ConfigurationExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Compiler\TemplatesOfModulesPass;
use Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Compiler\UniqueTaggedKeysPass;
use Yiggle\Hive\Shared\Infrastructure\Template\BundleTemplates;
use Yiggle\Hive\Slice\Slice;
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

    /**
     * Released migrations keep their namespace, so they match what a site has on record.
     */
    private const array MIGRATIONS_BEFORE_1_0 = [
        'Yiggle\FormWizardBundle\Migrations' => __DIR__ . '/../migrations',
        'Yiggle\Hive\Migrations' => __DIR__ . '/../migrations',
    ];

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
        $container->addCompilerPass(new TemplatesOfModulesPass(Slices::paths()));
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
        $builder->setParameter(BundleTemplates::DIRECTORIES, array_map(static fn (string $path): string => $path . '/templates', Slices::paths()));
        foreach (array_keys(Slices::installed()) as $key) {
            $builder->setParameter('yiggle_hive.' . $key . '.enabled', isset($on[$key]));
        }
        foreach ($on as $slice) {
            foreach ($slice->contexts() as $context) {
                $container->import($slice->path() . '/config/services/' . $context . '.php');
            }
        }
    }

    /**
     * Only for the slices that are on: a site has the tables, the mapping and the admin of what it uses. The tables of a slice
     * that is switched off stay, see `TablesOutOfUse`.
     */
    #[\Override]
    public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        foreach (Slices::installed() as $slice) {
            foreach ($slice->fallbacks() as $parameter => $value) {
                $builder->setParameter($parameter, $value);
            }
        }
        $builder->prependExtensionConfig('framework', [
            'translator' => [
                'paths' => array_values(array_filter(array_map(static fn (string $path): string => $path . '/translations', Slices::paths()), is_dir(...))),
            ],
        ]);
        $on = Slices::among($builder->getExtensionConfig($this->extensionAlias), $this->defaults($builder), $builder->getParameterBag());
        foreach ($on as $slice) {
            $directory = $slice->path() . '/config/prepend/';
            foreach (array_filter($slice->contexts(), static fn (string $context): bool => is_file($directory . $context . '.php')) as $context) {
                $container->import($directory . $context . '.php');
            }
        }
        if ($builder->hasExtension('doctrine_migrations')) {
            $builder->prependExtensionConfig('doctrine_migrations', [
                'migrations_paths' => array_merge(self::MIGRATIONS_BEFORE_1_0, ...array_values(array_map(static fn (Slice $slice): array => $slice->migrations(), $on))),
            ]);
        }
    }

    #[\Override]
    public function getPath(): string
    {
        return \dirname(__DIR__);
    }

    /**
     * @return array<string, mixed>
     */
    private function defaults(ContainerBuilder $builder): array
    {
        $extension = $this->getContainerExtension();
        $configuration = $extension instanceof ConfigurationExtensionInterface ? $extension->getConfiguration([], $builder) : null;

        return $configuration === null ? [] : new Processor()->processConfiguration($configuration, []);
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
