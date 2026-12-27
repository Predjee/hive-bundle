<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Shop;

use Yiggle\Hive\Shop\Application\Download\DownloadFile;
use Yiggle\Hive\Shop\Application\Download\DownloadFilesInterface;

final readonly class TestDownloadFiles implements DownloadFilesInterface
{
    #[\Override]
    public function find(int $id, string $locale): ?DownloadFile
    {
        return $id > 900 ? null : new DownloadFile($id, 'Bréad ' . $id . '.pdf', 'application/pdf', 7, static function () use ($id) {
            $stream = fopen('php://memory', 'r+');
            \assert(\is_resource($stream));
            fwrite($stream, 'file ' . $id);
            rewind($stream);

            return $stream;
        });
    }
}
