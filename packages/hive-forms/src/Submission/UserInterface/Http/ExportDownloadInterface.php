<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Http;

use Symfony\Component\HttpFoundation\Response;
use Yiggle\Hive\Submission\Application\Export\ExportAmount;

/**
 * A list as a file: an Excel sheet where the server can write one, CSV otherwise.
 *
 * @api
 * @use-only
 */
interface ExportDownloadInterface
{
    /**
     * @param string $prefix what the file holds, such as `export` or `codes`
     * @param string $title the sheet title and the readable part of the file name
     * @param string $fallback the file name part when the title has no letters or digits
     * @param list<string> $headers
     * @param iterable<list<string|int|float|\DateTimeInterface|ExportAmount|null>> $rows
     */
    public function send(string $prefix, string $title, string $fallback, array $headers, iterable $rows, bool $spreadsheet = true): Response;
}
