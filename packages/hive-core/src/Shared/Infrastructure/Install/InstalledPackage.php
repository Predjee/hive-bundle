<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Install;

/**
 * The composer package this code came in: the whole bundle, or its core.
 *
 * @internal
 */
final readonly class InstalledPackage
{
    public function __construct(
        private string $directory = __DIR__ . '/../../../..',
    ) {
    }

    public function name(): string
    {
        $composer = json_decode((string) file_get_contents($this->path('composer.json')), true, flags: \JSON_THROW_ON_ERROR);

        return \is_array($composer) && \is_string($composer['name'] ?? null) ? $composer['name'] : throw new \UnexpectedValueException('The package has no name.');
    }

    public function path(string $file): string
    {
        return $this->directory . '/' . $file;
    }
}
