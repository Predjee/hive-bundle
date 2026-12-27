<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Template;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Filesystem\Path;

/**
 * The site's templates that replace one of the bundle.
 *
 * @internal
 */
final readonly class SiteTemplates
{
    private string $directory;

    public function __construct(
        #[Autowire(param: 'twig.default_path')]
        string $templates,
        #[Autowire(param: 'kernel.project_dir')]
        private string $projectDir,
    ) {
        $this->directory = $templates . '/bundles/YiggleHiveBundle';
    }

    /**
     * @return list<TemplateOverride>
     */
    public function all(): array
    {
        $overrides = [];
        foreach (TwigFiles::in($this->directory) as $name => $path) {
            $overrides[] = TemplateOverride::of($name, (string) file_get_contents($path));
        }

        return $overrides;
    }

    public function find(string $name): ?TemplateOverride
    {
        return array_find($this->all(), static fn (TemplateOverride $override): bool => $override->name === $name);
    }

    /**
     * @return string where it is, from the project's directory
     */
    public function save(TemplateOverride $override): string
    {
        $path = $this->directory . '/' . $override->name;
        new Filesystem()->dumpFile($path, $override->source->code);

        return Path::makeRelative($path, $this->projectDir);
    }
}
