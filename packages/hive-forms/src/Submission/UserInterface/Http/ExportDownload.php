<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Http;

use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\String\Slugger\AsciiSlugger;
use Symfony\Component\String\Slugger\SluggerInterface;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Submission\Application\Export\CsvCellSanitizer;
use Yiggle\Hive\Submission\Application\Export\CsvNotation;
use Yiggle\Hive\Submission\Application\Export\ExportAmount;
use Yiggle\Hive\Submission\Application\Export\SpreadsheetExportWriterInterface;
use Yiggle\Hive\Submission\Application\Export\SubmissionCsvExporter;

/**
 * An Excel sheet where the runtime can write one, CSV otherwise. The CSV opens in a spreadsheet as it is (UTF-8 mark,
 * semicolons) and no cell can start a formula.
 *
 * @internal
 */
final readonly class ExportDownload implements ExportDownloadInterface
{
    public function __construct(
        private SpreadsheetExportWriterInterface $spreadsheets,
        private CsvCellSanitizer $cellSanitizer = new CsvCellSanitizer(),
        private SiteClock $clock = new SiteClock(),
        private SluggerInterface $slugger = new AsciiSlugger(),
    ) {
    }

    /**
     * @param string $prefix what the file holds, such as `export` or `codes`
     * @param string $title the sheet title and the readable part of the file name
     * @param string $fallback the file name part when the title has no letters or digits
     * @param list<string> $headers
     * @param iterable<list<string|int|float|\DateTimeInterface|ExportAmount|null>> $rows
     */
    #[\Override]
    public function send(string $prefix, string $title, string $fallback, array $headers, iterable $rows, bool $spreadsheet = true): Response
    {
        if ($spreadsheet && $this->spreadsheets->isSupported()) {
            $response = new BinaryFileResponse($this->spreadsheets->write($title, $headers, $rows), Response::HTTP_OK, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ], false);
            $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $this->filename($prefix, $title, $fallback, 'xlsx'));
            $response->deleteFileAfterSend();

            return $response;
        }

        $response = new StreamedResponse(fn () => $this->writeCsv($headers, $rows));
        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $response->headers->set('Content-Disposition', $response->headers->makeDisposition(
            ResponseHeaderBag::DISPOSITION_ATTACHMENT,
            $this->filename($prefix, $title, $fallback, 'csv'),
        ));

        return $response;
    }

    /**
     * @param list<string> $headers
     * @param iterable<list<string|int|float|\DateTimeInterface|ExportAmount|null>> $rows
     */
    private function writeCsv(array $headers, iterable $rows): void
    {
        $handle = fopen('php://output', 'wb');
        if (! \is_resource($handle)) {
            throw new \RuntimeException('Unable to open the output stream for a CSV download.');
        }
        $notation = CsvNotation::of(\Locale::getDefault());
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, array_map($this->cellSanitizer->sanitize(...), $headers), $notation->separator, escape: '');
        foreach ($rows as $row) {
            fputcsv($handle, array_map(fn (mixed $cell): string => $this->cellSanitizer->sanitize(self::text($cell, $notation)), $row), $notation->separator, escape: '');
        }
        fclose($handle);
    }

    private static function text(string|int|float|\DateTimeInterface|ExportAmount|null $cell, CsvNotation $notation): string
    {
        return match (true) {
            $cell === null => '',
            \is_int($cell), \is_float($cell) => (string) $cell,
            $cell instanceof \DateTimeInterface => SubmissionCsvExporter::formatCell(\DateTimeImmutable::createFromInterface($cell), $notation),
            default => SubmissionCsvExporter::formatCell($cell, $notation),
        };
    }

    private function filename(string $prefix, string $title, string $fallback, string $extension): string
    {
        $slug = $this->slugger->slug($title)->lower()->toString();

        return \sprintf('%s_%s_%s.%s', $prefix, $slug !== '' ? $slug : $fallback, $this->clock->today()->format('Ymd'), $extension);
    }
}
