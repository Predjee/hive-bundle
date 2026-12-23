<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Transfer;

/**
 * Where an uploaded import file waits between its preview, its trial runs and the import.
 *
 * @internal
 */
interface ImportFilesInterface
{
    /**
     * @return string the token the file is found by
     */
    public function keep(string $uploadedPath, string $format): string;

    /**
     * @return string|null the path, or null when the token is unknown or the file was removed
     */
    public function path(string $token, string $format): ?string;

    public function remove(string $token, string $format): void;
}
