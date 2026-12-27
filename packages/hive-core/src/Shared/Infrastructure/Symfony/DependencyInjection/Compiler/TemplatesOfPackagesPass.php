<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Compiler;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Every package of the bundle has templates under `@YiggleHive`. They come last, so what a site puts in
 * `templates/bundles/YiggleHiveBundle` goes before all of them.
 *
 * @internal
 */
final readonly class TemplatesOfPackagesPass implements CompilerPassInterface
{
    private const string NAMESPACE = 'YiggleHive';

    /**
     * @param list<string> $packages the root of each, that of the bundle first
     */
    public function __construct(
        private array $packages,
    ) {
    }

    #[\Override]
    public function process(ContainerBuilder $container): void
    {
        // Twig finds the first one itself, as that of the bundle.
        $directories = array_values(array_filter(array_map(static fn (string $package): string => $package . '/templates', \array_slice($this->packages, 1)), is_dir(...)));
        if ($directories === [] || ! $container->hasDefinition('twig.loader.native_filesystem')) {
            return;
        }
        $loader = $container->getDefinition('twig.loader.native_filesystem');
        foreach ($directories as $directory) {
            $loader->addMethodCall('addPath', [$directory, self::NAMESPACE]);
            $loader->addMethodCall('addPath', [$directory, '!' . self::NAMESPACE]);
        }
        if ($container->hasDefinition('twig.template_iterator')) {
            $iterator = $container->getDefinition('twig.template_iterator');
            $known = $iterator->getArguments()[1] ?? [];
            $iterator->replaceArgument(1, (\is_array($known) ? $known : []) + array_fill_keys($directories, self::NAMESPACE));
        }
    }
}
