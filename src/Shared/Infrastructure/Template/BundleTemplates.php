<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Template;

/**
 * The templates the bundle ships, by the name after `@YiggleHive/`.
 *
 * @internal
 */
final readonly class BundleTemplates
{
    public function __construct(
        private string $directory = __DIR__ . '/../../../../templates',
    ) {
    }

    /**
     * @return list<string>
     */
    public function names(): array
    {
        return array_keys(TwigFiles::in($this->directory));
    }

    public function find(string $name): ?TemplateSource
    {
        $path = TwigFiles::in($this->directory)[$name] ?? null;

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
}
