<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Template;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * The templates the bundle ships, by the name after `@YiggleHive/`.
 *
 * @internal
 */
final readonly class BundleTemplates
{
    public const string DIRECTORIES = 'yiggle_hive.template_directories';

    /**
     * @param list<string> $directories one for each package of the bundle
     */
    public function __construct(
        #[Autowire(param: self::DIRECTORIES)]
        private array $directories,
    ) {
    }

    /**
     * @return list<string>
     */
    public function names(): array
    {
        return array_keys($this->files());
    }

    public function find(string $name): ?TemplateSource
    {
        $path = $this->files()[$name] ?? null;

        return $path === null ? null : TemplateSource::of((string) file_get_contents($path));
    }

    /**
     * The full name for one typed short, such as `shop/_cart_line`.
     */
    public function nameOf(string $typed): ?string
    {
        $typed = ltrim((string) preg_replace('~^@!?YiggleHive/~', '', trim($typed)), '/');

        return array_find([$typed, $typed . '.html.twig', $typed . '.twig'], fn (string $name): bool => \in_array($name, $this->names(), true));
    }

    /**
     * @return array<string, string> path by name
     */
    private function files(): array
    {
        $files = array_merge(...array_map(TwigFiles::in(...), $this->directories));
        ksort($files);

        return $files;
    }
}
