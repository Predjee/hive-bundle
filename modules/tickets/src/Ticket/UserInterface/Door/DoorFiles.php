<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Door;

/**
 * The app of the door as it is in the bundle. It has no build and needs nothing of the site: a phone keeps the files, and opens
 * without a connection.
 *
 * @internal
 */
final class DoorFiles
{
    private const string DIRECTORY = __DIR__ . '/../../../../../../assets/door/';

    public const array TYPES = [
        'js' => 'text/javascript; charset=UTF-8',
        'css' => 'text/css; charset=UTF-8',
    ];

    private const string WORKER = 'worker.js';

    /**
     * @var array<string, string>|null
     */
    private ?array $files = null;

    /**
     * Another version of the bundle has other files.
     */
    public function version(): string
    {
        return hash('xxh64', implode("\0", $this->all()) . $this->worker());
    }

    /**
     * @return array<string, string> what is in them, by name
     */
    public function all(): array
    {
        return $this->files ??= array_diff_key(self::in('') + self::in('vendor/'), [
            self::WORKER => true,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private static function in(string $directory): array
    {
        $paths = glob(self::DIRECTORY . $directory . '*.{js,css}', \GLOB_BRACE) ?: [];

        return array_combine(array_map(static fn (string $path): string => $directory . basename($path), $paths), array_map(static fn (string $path): string => (string) file_get_contents($path), $paths));
    }

    public function worker(): string
    {
        return (string) file_get_contents(self::DIRECTORY . self::WORKER);
    }
}
